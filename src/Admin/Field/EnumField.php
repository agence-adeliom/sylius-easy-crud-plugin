<?php

declare(strict_types=1);

namespace Adeliom\SyliusEasyCrudPlugin\Admin\Field;

use Adeliom\SyliusEasyCrudPlugin\CrudFactory\Field\FieldInterface;
use Adeliom\SyliusEasyCrudPlugin\CrudFactory\Field\FieldTrait;
use Adeliom\SyliusEasyCrudPlugin\Helper\Enum;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class EnumField implements FieldInterface
{
    use FieldTrait;

    /**
     * @var string
     */
    public const OPTION_ENUM = 'enum';

    /**
     * @var string
     */
    public const OPTION_RENDER_AS_BADGES = 'renderAsBadges';

    /**
     * @var string
     */
    public const OPTION_RENDER_EXPANDED = 'renderAsExpanded';

    /**
     * @var string
     */
    public const OPTION_ALLOW_MULTIPLE_CHOICES = 'allowMultipleChoices';

    /**
     * @var string
     */
    public const OPTION_WIDGET = 'widget';

    /**
     * @var string
     */
    public const OPTION_ESCAPE_HTML_CONTENTS = 'escapeHtml';

    /**
     * @var string[]
     */
    public const VALID_BADGE_TYPES = ['success', 'warning', 'danger', 'info', 'primary', 'secondary', 'light', 'dark'];

    /**
     * @var string
     */
    public const WIDGET_AUTOCOMPLETE = 'autocomplete';

    /**
     * @var string
     */
    public const WIDGET_NATIVE = 'native';

    /**
     * @param string|false|null $label
     */
    public static function new(string $propertyName, $label = null): self
    {
        return (new self())
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(ChoiceType::class)
            ->addFormTheme('@SyliusEasyCrudPlugin/field/enum/form.html.twig')
            ->setGridTemplatePath('@SyliusEasyCrudPlugin/field/enum/grid.html.twig')
            ->setShowTemplatePath('@SyliusEasyCrudPlugin/field/enum/show.html.twig')
            ->setCustomOption(self::OPTION_ENUM, null)
            ->setCustomOption(self::OPTION_RENDER_AS_BADGES, true)
            ->setCustomOption(self::OPTION_RENDER_EXPANDED, false)
            ->setCustomOption(self::OPTION_WIDGET, self::WIDGET_NATIVE)
            ->setCustomOption(self::OPTION_ESCAPE_HTML_CONTENTS, true)
            ->setCustomOption(self::OPTION_ALLOW_MULTIPLE_CHOICES, false)
        ;
    }

    /**
     * Given enum must follow the same format used in Symfony Forms:.
     */
    public function setEnum(Enum|string $enumFcqn): self
    {
        if (is_string($enumFcqn) && !class_exists($enumFcqn)) {
            throw new InvalidConfigurationException(sprintf('Enum class must be a valid class extending %s. "%s" given.', Enum::class, $enumFcqn));
        }

        if (!is_a($enumFcqn, Enum::class, true)) {
            throw new InvalidConfigurationException(sprintf('Enum class must be a valid class extending %s. "%s" given.', Enum::class, $enumFcqn));
        }

        $this->setCustomOption(self::OPTION_ENUM, $enumFcqn);

        return $this;
    }

    /**
     * How the list and the show page display the translated label of the value:
     *   * true (default): a 'secondary' badge for every value
     *   * false: plain text
     *   * array: [$fieldValue => $badgeType, ...] (e.g. ['published' => 'success', 'pending' => 'warning']), 'secondary'
     *     for a value missing from the map
     *
     * Possible badge types: 'success', 'warning', 'danger', 'info', 'primary', 'secondary', 'light', 'dark'
     *
     * @param bool|array<int|string, string>|null $badgeSelector null is read as false
     */
    public function renderAsBadges(bool|array|null $badgeSelector = true): self
    {
        if (\is_array($badgeSelector)) {
            foreach ($badgeSelector as $value => $badgeType) {
                if (!\in_array($badgeType, self::VALID_BADGE_TYPES, true)) {
                    throw new InvalidConfigurationException(sprintf('The badge type of the value "%s" must be one of "%s" ("%s" given).', $value, implode('", "', self::VALID_BADGE_TYPES), $badgeType));
                }
            }
        }

        $this->setCustomOption(self::OPTION_RENDER_AS_BADGES, $badgeSelector ?? false);

        return $this;
    }

    public function renderExpanded(bool $expanded = true): self
    {
        $this->setCustomOption(self::OPTION_RENDER_EXPANDED, $expanded);

        return $this;
    }

    public function allowMultipleChoices(bool $allowMultipleChoices = true): self
    {
        $this->setCustomOption(self::OPTION_ALLOW_MULTIPLE_CHOICES, $allowMultipleChoices);

        return $this;
    }

    public function escapeHtml(bool $escape = true): self
    {
        $this->setCustomOption(self::OPTION_ESCAPE_HTML_CONTENTS, $escape);

        return $this;
    }
}
