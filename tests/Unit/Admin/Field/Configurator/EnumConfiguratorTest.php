<?php

declare(strict_types=1);

namespace Tests\Adeliom\SyliusEasyCrudPlugin\Unit\Admin\Field\Configurator;

use Adeliom\SyliusEasyCrudPlugin\Admin\Field\Configurator\EnumConfigurator;
use Adeliom\SyliusEasyCrudPlugin\Admin\Field\EnumField;
use Adeliom\SyliusEasyCrudPlugin\CrudFactory\Dto\FieldDto;
use Adeliom\SyliusEasyCrudPlugin\Enum\ThreeStateStatusEnum;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class EnumConfiguratorTest extends TestCase
{
    public function testSelectedChoicesGiveTheLabelAndASecondaryBadgeByDefault(): void
    {
        $field = $this->configuredField(EnumField::new('state')->setEnum(ThreeStateStatusEnum::class));

        $this->assertSame(
            [['value' => 'published', 'label' => 'sylius_easy_crud_plugin.enum.state.published', 'badgeClass' => 'badge bg-secondary-lt']],
            (new EnumConfigurator())->selectedChoices($field, 'published'),
        );
    }

    public function testSelectedChoicesUseTheBadgeTypeOfTheValue(): void
    {
        $field = $this->configuredField(EnumField::new('state')
            ->setEnum(ThreeStateStatusEnum::class)
            ->renderAsBadges(['published' => 'success', 'pending' => 'warning']));
        $configurator = new EnumConfigurator();

        $this->assertSame('badge bg-success-lt', $configurator->selectedChoices($field, 'published')[0]['badgeClass']);
        $this->assertSame('badge bg-warning-lt', $configurator->selectedChoices($field, 'pending')[0]['badgeClass']);
        $this->assertSame('badge bg-secondary-lt', $configurator->selectedChoices($field, 'unpublished')[0]['badgeClass']);
    }

    public function testSelectedChoicesHaveNoBadgeWhenRenderedAsText(): void
    {
        $field = $this->configuredField(EnumField::new('state')->setEnum(ThreeStateStatusEnum::class)->renderAsBadges(false));

        $this->assertNull((new EnumConfigurator())->selectedChoices($field, 'published')[0]['badgeClass']);
    }

    public function testSelectedChoicesReadAnEnumInstanceAndMultipleValues(): void
    {
        $field = $this->configuredField(EnumField::new('state')->setEnum(ThreeStateStatusEnum::class)->allowMultipleChoices());
        $configurator = new EnumConfigurator();

        $this->assertSame(['published'], array_column($configurator->selectedChoices($field, ThreeStateStatusEnum::PUBLISHED()), 'value'));
        $this->assertSame(['pending', 'published'], array_column($configurator->selectedChoices($field, ['pending', 'published']), 'value'));
    }

    public function testSelectedChoicesLeaveOutAnEmptyOrUnknownValue(): void
    {
        $field = $this->configuredField(EnumField::new('state')->setEnum(ThreeStateStatusEnum::class));
        $configurator = new EnumConfigurator();

        $this->assertSame([], $configurator->selectedChoices($field, null));
        $this->assertSame([], $configurator->selectedChoices($field, ''));
        $this->assertSame([], $configurator->selectedChoices($field, 'archived'));
    }

    public function testTheGridTemplateShowsTheTranslatedLabelInABadge(): void
    {
        $field = $this->configuredField(EnumField::new('state')
            ->setEnum(ThreeStateStatusEnum::class)
            ->renderAsBadges(['published' => 'success']));

        $html = $this->twig()->render('@SyliusEasyCrudPlugin/field/enum/grid.html.twig', [
            'data' => 'published',
            'options' => ['vars' => ['field' => $field]],
        ]);

        $this->assertSame('<span class="badge bg-success-lt" data-enum-value="published">sylius_easy_crud_plugin.enum.state.published</span>', trim($html));
    }

    public function testTheGridTemplateShowsPlainTextWithoutBadges(): void
    {
        $field = $this->configuredField(EnumField::new('state')->setEnum(ThreeStateStatusEnum::class)->renderAsBadges(false));

        $html = $this->twig()->render('@SyliusEasyCrudPlugin/field/enum/grid.html.twig', [
            'data' => 'pending',
            'options' => ['vars' => ['field' => $field]],
        ]);

        $this->assertSame('<span data-enum-value="pending">sylius_easy_crud_plugin.enum.state.pending</span>', trim($html));
    }

    private function configuredField(EnumField $field): FieldDto
    {
        $dto = $field->getAsDto();
        $configurator = new EnumConfigurator();
        $configurator->configure($dto);
        $dto->setConfigurator($configurator);

        return $dto;
    }

    private function twig(): Environment
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 5) . '/templates', 'SyliusEasyCrudPlugin');
        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension());

        return $twig;
    }
}
