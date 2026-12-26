<?php
declare(strict_types = 1);
namespace App\Form\Type;

use App\DTO\SettingsAppDto;
use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire générique de SettingsApp.
 *
 * @extends AbstractType<null>
 */
class SettingsAppFormType extends AbstractType {

  public function buildForm(FormBuilderInterface $builder, array $options): void {
    $builder->add('currency', TextType::class, [
      'label' => 'Devise (code ISO 4217)',
      'required' => true,
      'attr' => [
        'maxlength' => 3,
        'placeholder' => 'XAF'
      ]
    ])
      ->add('status', CheckboxType::class, [
      'label' => 'Actif',
      'required' => false
    ])
      ->add('submit', SubmitType::class, [
      'label' => 'Enregistrer',
      'attr' => [
        'class' => 'btn btn-primary'
      ]
    ]);
  }

  public function configureOptions(OptionsResolver $resolver): void {
    $resolver->setDefaults([
      'data_class' => SettingsAppDto::class,
      'current_user' => null,
      'csrf_protection' => false
    ]);
    $resolver->setAllowedTypes('current_user', [
      'null',
      User::class
    ]);
  }
}
