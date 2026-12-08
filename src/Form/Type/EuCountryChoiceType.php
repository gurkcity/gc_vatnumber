<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

namespace Onlineshopmodule\PrestaShop\Module\Vatnumber\Form\Type;

use Onlineshopmodule\PrestaShop\Module\Vatnumber\CountryConfiguration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EuCountryChoiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $officialIsoCodes = $options['official_iso_codes'];

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($officialIsoCodes) {
            $event->setData($this->normalizeSelection($event->getData(), $officialIsoCodes));
        });

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use ($officialIsoCodes) {
            $event->setData($this->normalizeSelection($event->getData(), $officialIsoCodes));
        });
    }

    public function buildView(FormView $view, FormInterface $form, array $options)
    {
        $listedIsoCodes = array_column($options['countries'], 'iso_code');

        $view->vars['countries'] = $options['countries'];
        $view->vars['zones'] = $options['zones'];
        $view->vars['missing_official_iso_codes'] = array_values(array_diff(
            $options['official_iso_codes'],
            $listedIsoCodes
        ));
        $view->vars['value'] = $this->normalizeSelection($form->getData(), $options['official_iso_codes']);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'countries' => [],
            'zones' => [],
            'official_iso_codes' => CountryConfiguration::officialEuIsoCodes(),
            'compound' => false,
            // The country checkboxes submit an array. Symfony drops that array
            // and shows "This value is not valid." unless multiple is enabled.
            'multiple' => true,
        ]);

        $resolver->setAllowedTypes('countries', 'array');
        $resolver->setAllowedTypes('zones', 'array');
        $resolver->setAllowedTypes('official_iso_codes', 'array');
    }

    public function getBlockPrefix(): string
    {
        return 'eu_country_choice';
    }

    /**
     * @param mixed $selection
     * @param string[] $officialIsoCodes
     *
     * @return string[]
     */
    private function normalizeSelection($selection, array $officialIsoCodes): array
    {
        $codes = CountryConfiguration::toIsoList($selection);

        return array_values(array_unique(array_merge($officialIsoCodes, $codes)));
    }
}
