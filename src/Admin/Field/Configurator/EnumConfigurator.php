<?php

declare(strict_types=1);

namespace Adeliom\SyliusEasyCrudPlugin\Admin\Field\Configurator;

use Adeliom\SyliusEasyCrudPlugin\Admin\Field\EnumField;
use Adeliom\SyliusEasyCrudPlugin\CrudFactory\Dto\FieldDto;
use Adeliom\SyliusEasyCrudPlugin\CrudFactory\Field\FieldConfiguratorInterface;
use Adeliom\SyliusEasyCrudPlugin\Helper\Enum;
use Sylius\Resource\Model\ResourceInterface;

final class EnumConfigurator implements FieldConfiguratorInterface
{
    public function supports(FieldDto $field, ?ResourceInterface $resource = null): bool
    {
        return EnumField::class === $field->getFieldFqcn();
    }

    public function configure(FieldDto $field, ?ResourceInterface $resource = null): void
    {
        $isExpanded = $field->getCustomOption(EnumField::OPTION_RENDER_EXPANDED);
        $isMultiple = $field->getCustomOption(EnumField::OPTION_ALLOW_MULTIPLE_CHOICES);

        /** @var Enum|string|null $enum */
        $enum = $field->getCustomOption(EnumField::OPTION_ENUM);

        assert($enum instanceof Enum || is_string($enum), sprintf('The "%s" choice field\'s ENUM option must be an instance of "%s" or a string representing the Enum class name.', $field->getProperty(), Enum::class));

        $choices = $this->getChoices($enum, $field);

        if (empty($choices)) {
            throw new \InvalidArgumentException(sprintf('The "%s" choice field must define its possible choices using the setEnum() method.', $field->getProperty()));
        }

        $field->setFormTypeOptionIfNotSet('choices', $choices);
        $field->setFormTypeOptionIfNotSet('expanded', $isExpanded);
        $field->setFormTypeOptionIfNotSet('multiple', $isMultiple);
        $field->setFormTypeOptionIfNotSet('block_prefix', 'enum');

        $field->setCustomOption(EnumField::OPTION_WIDGET, EnumField::WIDGET_NATIVE);

        $field->setFormTypeOptionIfNotSet('placeholder', '');

        // the value of this form option must be a string to properly propagate it as an HTML attribute value
        $field->setFormTypeOption('attr.data-ea-autocomplete-render-items-as-html', $field->getCustomOption(EnumField::OPTION_ESCAPE_HTML_CONTENTS) ? 'false' : 'true');
    }

    /**
     * @return array<string, mixed>
     */
    private function getChoices(Enum|string|null $enum, FieldDto $field): array
    {
        if (null === $enum) {
            return [];
        }

        if (is_string($enum) && !is_subclass_of($enum, Enum::class)) {
            return [];
        }

        $choicesEnum = $enum::toArray();
        $choices = [];
        foreach ($choicesEnum as $v) {
            if (!\is_scalar($v)) {
                continue;
            }
            $choices[sprintf('sylius_easy_crud_plugin.enum.%s.%s', $field->getProperty(), $v)] = $v;
        }

        return $choices;
    }

    /**
     * The selected values of the field, as the list and the show page display them: the label of the value in the
     * `choices` form option (a translation key), and the CSS classes of its badge (null when rendered as text).
     * A value missing from the choices is left out.
     *
     * @return list<array{value: int|string, label: string, badgeClass: string|null}>
     */
    public function selectedChoices(FieldDto $field, mixed $value): array
    {
        $choices = $field->getFormTypeOption('choices');
        if (!\is_array($choices)) {
            return [];
        }

        $labels = [];
        foreach ($choices as $label => $choice) {
            if (\is_int($choice) || \is_string($choice)) {
                $labels[$choice] = (string) $label;
            }
        }

        $badgeSelector = $field->getCustomOption(EnumField::OPTION_RENDER_AS_BADGES);
        $selected = [];
        // a scalar or an Enum for a single choice, an array for multiple choices
        foreach (\is_array($value) ? $value : [$value] as $selectedValue) {
            if ($selectedValue instanceof Enum) {
                $selectedValue = $selectedValue->getValue();
            }
            if ((!\is_int($selectedValue) && !\is_string($selectedValue)) || !isset($labels[$selectedValue])) {
                continue;
            }

            $selected[] = [
                'value' => $selectedValue,
                'label' => $labels[$selectedValue],
                'badgeClass' => $this->badgeClass($badgeSelector, $selectedValue),
            ];
        }

        return $selected;
    }

    private function badgeClass(mixed $badgeSelector, int|string $value): ?string
    {
        if (\is_array($badgeSelector)) {
            $badgeType = $badgeSelector[$value] ?? 'secondary';
        } elseif (true === $badgeSelector) {
            $badgeType = 'secondary';
        } else {
            return null;
        }

        return sprintf('badge bg-%s-lt', \is_string($badgeType) ? $badgeType : 'secondary');
    }

    public function formatValue(FieldDto $field, mixed $value): mixed
    {
        return $value;
    }
}
