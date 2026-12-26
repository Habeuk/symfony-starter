<?php
declare(strict_types = 1);
namespace App\Command;

use App\Entity\User;
use App\Enum\Role;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Crée un compte super-administrateur, actif et déjà vérifié.
 *
 *   php bin/console app:create-admin
 *   php bin/console app:create-admin --email=admin@example.com --first-name=Awa --last-name=Diallo
 *
 * Le mot de passe est toujours saisi en masqué (deux fois) : il n'apparaît
 * jamais dans l'historique du shell. La commande ne peut donc pas tourner
 * en mode non interactif (-n).
 */
#[AsCommand(name: 'app:create-admin', description: 'Créer un compte super-administrateur')]
class CreateAdminCommand extends Command {

  public const PASSWORD_MIN_LENGTH = 8;

  public function __construct(private readonly EntityManagerInterface $entityManager, private readonly UserRepository $userRepository,
    private readonly UserPasswordHasherInterface $passwordHasher) {
    parent::__construct();
  }

  protected function configure(): void {
    $this->addOption('email', null, InputOption::VALUE_REQUIRED, 'Adresse e-mail (identifiant de connexion)')
      ->addOption('first-name', null, InputOption::VALUE_REQUIRED, 'Prénom')
      ->addOption('last-name', null, InputOption::VALUE_REQUIRED, 'Nom');
  }

  protected function execute(InputInterface $input, OutputInterface $output): int {
    $io = new SymfonyStyle($input, $output);
    if (! $input->isInteractive()) {
      $io->error('Le mot de passe doit être saisi : lancez la commande sans -n.');
      return Command::INVALID;
    }

    try {
      // Une option fournie est contrôlée de la même façon qu'une réponse saisie.
      $emailOption = $this->option($input, 'email');
      $email = $emailOption !== null ? $this->validateEmail($emailOption) : self::validateName($io->ask('Adresse e-mail', null, $this->validateEmail(...)));
      $firstNameOption = $this->option($input, 'first-name');
      $firstName = $firstNameOption ?? self::validateName($io->ask('Prénom', null, self::validateName(...)));
      $lastNameOption = $this->option($input, 'last-name');
      $lastName = $lastNameOption ?? self::validateName($io->ask('Nom', null, self::validateName(...)));
    }
    catch (\InvalidArgumentException $e) {
      $io->error($e->getMessage());
      return Command::INVALID;
    }

    $password = $io->askHidden(sprintf('Mot de passe (%d caractères minimum)', self::PASSWORD_MIN_LENGTH), self::validatePassword(...));
    $confirmation = $io->askHidden('Confirmez le mot de passe');
    if (! is_string($password) || $password !== $confirmation) {
      $io->error('Les deux mots de passe ne correspondent pas.');
      return Command::INVALID;
    }

    $admin = new User();
    $admin->setEmail($email);
    $admin->firstName = $firstName;
    $admin->lastName = $lastName;
    $admin->setRoles([
      Role::ROLE_USER->value,
      Role::ROLE_ADMIN->value,
      Role::ROLE_SUPER_ADMIN->value
    ]);
    $admin->setHashedPassword($this->passwordHasher->hashPassword($admin, $password));
    // Compte créé par l'exploitant : vérifié et actif d'office.
    $admin->setIsVerified(true);
    $admin->activate();

    $this->entityManager->persist($admin);
    $this->entityManager->flush();

    $io->success(sprintf('Super-administrateur créé : %s (id %d).', $email, $admin->getId() ?? 0));
    return Command::SUCCESS;
  }

  private function option(InputInterface $input, string $name): ?string {
    $value = $input->getOption($name);
    return is_string($value) && trim($value) !== '' ? trim($value) : null;
  }

  /**
   * @throws \InvalidArgumentException adresse vide, invalide ou déjà utilisée
   */
  public function validateEmail(mixed $value): string {
    $email = is_string($value) ? trim($value) : '';
    if ($email === '') {
      throw new \InvalidArgumentException('L\'adresse e-mail est obligatoire.');
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
      throw new \InvalidArgumentException('Adresse e-mail invalide.');
    }
    if ($this->userRepository->findOneBy([
      'email' => $email
    ]) !== null) {
      throw new \InvalidArgumentException(sprintf('Un compte existe déjà avec l\'adresse %s.', $email));
    }
    return $email;
  }

  /**
   * @throws \InvalidArgumentException champ vide
   */
  public static function validateName(mixed $value): string {
    $name = is_string($value) ? trim($value) : '';
    if ($name === '') {
      throw new \InvalidArgumentException('Ce champ est obligatoire.');
    }
    return $name;
  }

  /**
   * @throws \InvalidArgumentException mot de passe trop court
   */
  public static function validatePassword(mixed $value): string {
    if (! is_string($value) || mb_strlen($value) < self::PASSWORD_MIN_LENGTH) {
      throw new \InvalidArgumentException(sprintf('Le mot de passe doit contenir au moins %d caractères.', self::PASSWORD_MIN_LENGTH));
    }
    return $value;
  }
}
