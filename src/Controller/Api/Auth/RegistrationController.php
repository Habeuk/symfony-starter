<?php
declare(strict_types = 1);
namespace App\Controller\Api\Auth;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\RequestRateLimiter;
use App\Service\User\AccountActivationService;
use Habeuk\HbkSymfony\Controller\Api\BaseApiCrud;
use Habeuk\HbkSymfony\Enum\PermissionEnum;
use Habeuk\HbkSymfony\Security\AnonymousUser;
use Habeuk\HbkSymfony\Security\EmailVerifier;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use Webmozart\Assert\Assert;

/**
 * Création de compte par l'utilisateur lui-même, activé par un lien envoyé par e-mail.
 *
 * 1. GET  /api/form-fields/UserAnonymousUser/create : formulaire d'inscription.
 * 2. POST /api/user/register : crée le compte, inactif (isVerified = false), et envoie le lien.
 * 3. GET  /api/verify/email : le clic sur le lien active le compte puis redirige vers le frontend.
 * POST /api/user/resend-verification : renvoie le lien (réponse identique que le compte existe ou non).
 *
 * Ces routes sont publiques (pare-feu register_form, register_api, verify_email_api) et
 * limitées en débit (config/packages/rate_limiter.yaml). La modification d'un compte
 * passe par le CRUD générique, authentifié.
 */
#[Route('/api')]
class RegistrationController extends BaseApiCrud {

  public const GENERIC_RESEND_MESSAGE = 'Si un compte non activé existe pour cette adresse, un nouveau lien d\'activation vient de lui être envoyé.';

  public const TOO_MANY_REQUESTS_MESSAGE = 'Trop de tentatives. Réessayez plus tard.';

  /**
   * Recupere le formulaire d'inscription en JSON.
   */
  #[Route('/form-fields/UserAnonymousUser/create', name: 'api_form_user_fields', methods: [
    'GET'
  ])]
  public function getFormDefinitions(): JsonResponse {
    $entityName = 'User';
    if (! $this->baseValidation($entityName)) {
      return $this->json([
        'error' => 'Entity/Form not found : ' . $entityName
      ], Response::HTTP_UNAUTHORIZED);
    }
    return $this->json($this->baseFormEntityDefinition(PermissionEnum::CREATE->value, AnonymousUser::getUser()));
  }

  /**
   * Crée un compte inactif et envoie le lien d'activation.
   */
  #[Route('/user/register', name: 'api_user_save', methods: [
    'POST'
  ])]
  public function saveEntity(Request $request, AccountActivationService $accountActivation,
    #[Autowire(service: 'limiter.registration_ip')] RateLimiterFactoryInterface $registrationIpLimiter): JsonResponse {
    $data = json_decode($request->getContent(), true);
    if (! is_array($data)) {
      return $this->json([
        'error' => 'Corps de requête invalide.'
      ], Response::HTTP_BAD_REQUEST);
    }
    // Cette route ne fait que créer : la modification d'un compte exige d'être connecté.
    if (($data['id'] ?? null) !== null) {
      return $this->json([
        'error' => 'Cette route sert uniquement à créer un compte.'
      ], Response::HTTP_BAD_REQUEST);
    }
    if (RequestRateLimiter::exceeded([
      [
        $registrationIpLimiter,
        $request->getClientIp() ?? 'unknown'
      ]
    ])) {
      return $this->json([
        'error' => self::TOO_MANY_REQUESTS_MESSAGE
      ], Response::HTTP_TOO_MANY_REQUESTS);
    }

    $anonymous = AnonymousUser::getUser();
    if (! $this->baseValidation('User') || $this->entityClass === null || $this->entityDtoClass === null) {
      return $this->json([
        'error' => 'Entity/Dto not found : User'
      ], Response::HTTP_PRECONDITION_FAILED);
    }
    $entityClass = $this->entityClass;
    $entityDtoClass = $this->entityDtoClass;
    $accessDefinition = $this->entityAccessChecker->canCreateDefinition($entityClass, $anonymous);
    if (! $accessDefinition->granted) {
      return $this->json([
        'error' => $accessDefinition->message
      ], $accessDefinition->statusCode);
    }

    try {
      $dto = $this->apiDatasMapper->fromArrayToDto($data, $entityDtoClass, [
        PermissionEnum::CREATE->value
      ]);
      $prepareEntity = $this->apiDatasMapper->fromDtoToNewEntity($dto, $entityClass);
      $this->entityResolver->resolve($dto, $prepareEntity, $data);
      $entity = $this->apiDatasMapper->entityValidate($prepareEntity);
      Assert::isInstanceOf($entity, User::class);
      // Un compte créé ici n'est jamais vérifié, actif ni privilégié, quoi qu'envoie le client.
      $entity->setIsVerified(false);
      $entity->setStatus(false);
      $entity->setRoles([
        'ROLE_USER'
      ]);
      $this->entityManager->persist($entity);
      $this->entityManager->flush();
      $accountActivation->sendActivationLink($entity);
      return $this->json($this->loadContentArray($entity, $entityDtoClass), Response::HTTP_CREATED);
    }
    catch (ValidationFailedException $e) {
      return $this->json([
        'error' => 'Certains champs ne sont pas bien remplis.',
        'form_errors' => $e->getViolations()
      ], Response::HTTP_PRECONDITION_FAILED);
    }
    catch (\Throwable $e) {
      return $this->error($e, $anonymous, 'Une erreur s\'est produite lors de la création du compte.');
    }
  }

  /**
   * Renvoie le lien d'activation d'un compte non encore activé.
   *
   * La réponse est toujours la même : elle ne révèle pas si l'adresse a un compte.
   */
  #[Route('/user/resend-verification', name: 'api_user_resend_verification', methods: [
    'POST'
  ])]
  public function resendVerification(Request $request, AccountActivationService $accountActivation,
    #[Autowire(service: 'limiter.verification_resend_ip')] RateLimiterFactoryInterface $resendIpLimiter,
    #[Autowire(service: 'limiter.verification_resend_email')] RateLimiterFactoryInterface $resendEmailLimiter): JsonResponse {
    $data = json_decode($request->getContent(), true);
    $email = is_array($data) && is_string($data['email'] ?? null) ? trim($data['email']) : '';
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
      return $this->json([
        'message' => self::GENERIC_RESEND_MESSAGE
      ]);
    }
    if (RequestRateLimiter::exceeded([
      [
        $resendIpLimiter,
        $request->getClientIp() ?? 'unknown'
      ],
      [
        $resendEmailLimiter,
        $email
      ]
    ])) {
      return $this->json([
        'error' => self::TOO_MANY_REQUESTS_MESSAGE
      ], Response::HTTP_TOO_MANY_REQUESTS);
    }
    $accountActivation->resend($email);
    return $this->json([
      'message' => self::GENERIC_RESEND_MESSAGE
    ]);
  }

  /**
   * Traite le clic sur le lien d'activation puis redirige vers le frontend
   * (/app/verification?status=success|error).
   */
  #[Route('/verify/email', name: AccountActivationService::VERIFY_ROUTE, methods: [
    'GET'
  ])]
  public function verifyUserEmail(Request $request, TranslatorInterface $translator, UserRepository $userRepository, ParameterBagInterface $params,
    EmailVerifier $emailVerifier): Response {
    $frontendBase = $params->get('frontend_url');
    Assert::string($frontendBase, "L'url du frontend n'est pas configurée correctement");
    $frontendBase = rtrim($frontendBase, '/');
    $uuid = $request->query->getString('uuid');
    if ($uuid === '') {
      return $this->redirect($frontendBase . '/app/verification?status=error&code=invalid_params');
    }
    $user = $userRepository->findOneBy([
      'uuid' => $uuid
    ]);
    if (null === $user) {
      return $this->redirect($frontendBase . '/app/verification?status=error&code=invalid_link');
    }
    // Valide le lien signé, passe isVerified et status à true, puis enregistre.
    try {
      $emailVerifier->handleEmailConfirmation($request, $user);
      return $this->redirect($frontendBase . '/app/verification?status=success');
    }
    catch (VerifyEmailExceptionInterface $exception) {
      $errorMessage = $translator->trans($exception->getReason(), [], 'VerifyEmailBundle');
      return $this->redirect($frontendBase . '/app/verification?status=error&message=' . urlencode($errorMessage));
    }
  }
}
