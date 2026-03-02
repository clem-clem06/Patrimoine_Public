<?php

namespace App\Form;

use App\Entity\EtatGeneral;
use App\Entity\Localisation;
use App\Entity\ObjetCollection;
use App\Entity\Type;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Doctrine\ORM\EntityRepository;

class ObjetCollectionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // =================================================================
            // 1. IDENTIFICATION & LOCALISATION
            // =================================================================

            // Le Numéro Inventaire est généré automatiquement par le Controller

            ->add('type', EntityType::class, [
                'class' => Type::class,
                'choice_label' => 'type',
                'placeholder' => 'Choisir un type d\'objet...',
                'required' => true,
            ])
            ->add('localisation', EntityType::class, [
                'class' => Localisation::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisir une localisation...',
                'required' => false,
            ])
            ->add('emplacementExact', TextType::class, [
                'label' => 'Précision emplacement',
                'required' => false,
                'attr' => ['list' => 'list_emplacements', 'autocomplete' => 'off']
            ])

            // =================================================================
            // 2. AUTEUR & DATATION
            // =================================================================

            ->add('auteurAtelier', TextType::class, [
                'label' => 'Auteur / Atelier',
                'required' => false,
                'attr' => ['list' => 'list_auteurs', 'autocomplete' => 'off']
            ])
            ->add('datation', TextType::class, [
                'label' => 'Datation',
                'required' => false,
                'attr' => ['list' => 'list_datations', 'autocomplete' => 'off'] // Si tu veux une liste ici aussi
            ])
            ->add('emplacementDatation', TextType::class, [
                'label' => 'Emplacement de la datation (sur l\'œuvre)',
                'required' => false,
            ])
            ->add('typeContenu', TextType::class, [
                'label' => 'Type de contenu de la datation',
                'required' => false,
            ])
            ->add('bibliographie', TextareaType::class, [
                'required' => false,
            ])

            // =================================================================
            // 3. DESCRIPTION TECHNIQUE
            // =================================================================

            ->add('materiau', TextType::class, [
                'required' => false,
                'attr' => ['list' => 'list_materiaux', 'autocomplete' => 'off']
            ])
            ->add('technique', TextType::class, [
                'required' => false,
                'attr' => ['list' => 'list_techniques', 'autocomplete' => 'off']
            ])
            ->add('dimensions', TextType::class, [
                'required' => false,
                'attr' => ['placeholder' => 'ex: H. 100 x L. 50 cm']
            ])
            ->add('descriptionVisuel', TextareaType::class, [
                'label' => 'Description Visuelle (Courte)',
                'required' => false,
                'attr' => ['rows' => 3]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description Complète',
                'required' => false,
                'attr' => ['rows' => 5]
            ])

            // =================================================================
            // 4. HISTORIQUE & STATUT
            // =================================================================

            ->add('dateEntree', TextType::class, [
                'label' => 'Date d\'entrée',
                'attr' => ['placeholder' => 'ex: 12 janvier 2005'],
                'required' => false,
            ])
            ->add('provenanceStatut', TextareaType::class, [
                'label' => 'Provenance',
                'required' => false,
            ])

            // =================================================================
            // 5. ÉTAT & RESTAURATION
            // =================================================================

            ->add('etatGeneral', EntityType::class, [
                'class' => EtatGeneral::class,
                'choice_label' => 'etat',
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('e')
                        ->orderBy('e.id', 'ASC');
                },
                'placeholder' => 'État général...',
                'required' => false,
            ])
            ->add('precisionEtat', TextareaType::class, [
                'label' => 'Précision sur l\'état',
                'required' => false,
            ])
            ->add('dateConstat', TextType::class, [
                'label' => 'Date du constat d\'état',
                'required' => false,
            ])
            ->add('restauration', ChoiceType::class, [
                'label' => 'A été restauré ?',
                'choices' => [
                    'Non' => 'non',
                    'Oui' => 'oui',
                ],
                'placeholder' => 'Inconnu',
                'required' => false,
            ])
            ->add('dateRestauration', TextType::class, [
                'label' => 'Date de restauration (si oui)',
                'required' => false,
            ])

            // =================================================================
            // 6. ADMINISTRATION / POP / CLASSEMENT
            // =================================================================

            ->add('codePop', TextType::class, [
                'label' => 'Code base POP',
                'required' => false,
            ])
            ->add('liensPop', TextType::class, [
                'label' => 'Lien vers la base POP',
                'required' => false,
            ])
            ->add('classe', ChoiceType::class, [
                'label' => 'Classé au patrimoine ?',
                'choices' => [
                    'Inconnu' => 'inconnu',
                    'Non' => 'non',
                    'Oui' => 'oui',
                ],
                'expanded' => true,
                'multiple' => false,
                'placeholder' => false,
            ])
            ->add('inscrit', ChoiceType::class, [
                'label' => 'Inscrit au patrimoine ?',
                'choices' => [
                    'Inconnu' => 'inconnu',
                    'Non' => 'non',
                    'Oui' => 'oui',
                ],
                'expanded' => true,
                'multiple' => false,
                'placeholder' => false,
            ])
            ->add('supprimer', ChoiceType::class, [
                'label' => 'Mettre cet objet à la corbeille ?',
                'choices' => [
                    'Non' => 'non',
                    'Oui' => 'oui',
                ],
                'expanded' => true,
                'multiple' => false,
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaires internes',
                'required' => false,
            ])

            // =================================================================
            // 7. IMAGES
            // =================================================================

            ->add('imageFiles', CollectionType::class, [
                'entry_type' => FileType::class,
                'entry_options' => [
                    'label' => false, // On cache le label "Image" pour chaque ligne
                    'attr' => ['class' => 'form-control'],
                ],
                'allow_add' => true,
                'allow_delete' => true,
                'mapped' => false, // On gère toujours ça manuellement dans le contrôleur
                'by_reference' => false,
                //la quantité maximum d'images est a modifier en BDD avec le varchar sa bloque à 150 caractères change aussi 'src/Entity/ObjetCollection.php'
            ])

            // =================================================================
            // 7. PRET (Champs non mappés)
            // =================================================================

            ->add('isPret', CheckboxType::class, [
                'mapped' => false,
                'label' => 'Ceci est un prêt (ou une mise en dépôt)',
                'required' => false,
                'attr' => ['class' => 'form-check-input fw-bold'],
                'row_attr' => ['class' => 'mt-4 border-top pt-3'],
            ])
            ->add('pretSens', ChoiceType::class, [
                'mapped' => false,
                'label' => 'Sens du prêt',
                'required' => false,
                'choices' => [
                    'Sortant (On prête une œuvre à un autre musée)' => 'sortant',
                    'Entrant (On reçoit une œuvre d\'un autre musée)' => 'entrant',
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('pretOrganisme', TextType::class, [
                'mapped' => false,
                'label' => 'Organisme (Musée partenaire / Prêteur)',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Musée du Louvre'],
            ])
            ->add('pretDateRetour', DateType::class, [
                'mapped' => false,
                'label' => 'Date de retour prévue',
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('pretDate', DateType::class, [
                'mapped' => false,
                'label' => 'Date du début du pret',
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ObjetCollection::class,
            'translation_domain' => false,
        ]);
    }
}
