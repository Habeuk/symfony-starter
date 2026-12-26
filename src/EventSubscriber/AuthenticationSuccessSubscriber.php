<?php
declare(strict_types = 1);
namespace App\EventSubscriber;

use Habeuk\HbkSymfony\DTO\BaseDto;
use App\DTO\UserDto;
use App\Entity\User;
use Habeuk\HbkSymfony\Service\ApiDatasMapper;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Habeuk\HbkSymfony\Controller\Traits\BaseApiTrait;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class AuthenticationSuccessSubscriber implements EventSubscriberInterface {
  use BaseApiTrait;
  
  function __construct(public ApiDatasMapper $apiDatasMapper, #[Autowire('%lexik_jwt_authentication.token_ttl%')] private readonly int $tokenTtl) {}
  
  public static function getSubscribedEvents(): array {
    return [
      Events::AUTHENTICATION_SUCCESS => 'onAuthenticationSuccess'
    ];
  }
  
  public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void {
    $user = $event->getUser();
    
    if (! $user instanceof User) {
      return;
    }
    
    $data = $event->getData();
    $groups = [
      BaseDto::REFERENCE,
      BaseDto::LIST
    ];
    $data['user'] = $this->loadContentArray($user, UserDto::class, true, $groups);
    $data['expires_in'] = $this->tokenTtl;
    $event->setData($data);
  }
}