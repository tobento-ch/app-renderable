<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\App\Renderable;

use Psr\Container\ContainerInterface;
use Tobento\App\Block\BlockInterface;
use Tobento\App\Block\EditorInterface;
use Tobento\App\Block\EditorsInterface;
use Tobento\Service\Renderable\RenderableFactoryInterface;
use Tobento\Service\Renderable\RenderableInterface;
use Tobento\Service\Renderable\RenderablesInterface;
use Tobento\Service\Repository\LocalesAware;
use Tobento\Service\View\ViewInterface;

/**
 * Creates the blocks renderable from stored blocks, e.g. the value of a block editor field.
 *
 * Always creates a Blocks renderable, so views can safely call its methods.
 * Without app-block or without valid blocks, it has no blocks and renders nothing.
 * Each block is created by the editor it was stored with.
 * Blocks placed in positions are rendered by the block views editor middleware of app-block.
 */
class BlocksFactory implements RenderableFactoryInterface
{
    /**
     * Create a new BlocksFactory.
     *
     * @param ContainerInterface $container Used to get the editors, as app-block is optional.
     * @param ViewInterface $view
     * @param string $viewName The view rendering the blocks.
     */
    public function __construct(
        protected ContainerInterface $container,
        protected ViewInterface $view,
        protected string $viewName = 'block/blocks',
    ) {}

    /**
     * Create a renderable for the given type and value.
     *
     * @param string $name The key of the value.
     * @param null|string $type The renderable type.
     * @param mixed $value The stored blocks.
     * @param RenderablesInterface $renderables Provides access to sibling values.
     * @return RenderableInterface
     */
    public function createRenderable(
        string $name,
        null|string $type,
        mixed $value,
        RenderablesInterface $renderables,
    ): RenderableInterface {
        if (!is_array($value)) {
            $value = [];
        }

        return new Blocks(
            blocks: $this->createBlocks(value: $value),
            value: $value,
            view: $this->view,
            viewName: $this->viewName,
        );
    }

    /**
     * Returns the created blocks, sorted by their sort order.
     * Blocks of an editor not existing are skipped.
     *
     * @param array<array-key, mixed> $value
     * @return array<array-key, BlockInterface>
     */
    protected function createBlocks(array $value): array
    {
        if (empty($value) || !$this->container->has(EditorsInterface::class)) {
            return [];
        }

        $editors = $this->container->get(EditorsInterface::class);

        if (!$editors instanceof EditorsInterface) {
            return [];
        }

        $entities = [];

        foreach ($value as $block) {
            if (!is_array($block)) {
                continue;
            }

            $editorName = $block['editor'] ?? null;

            if (!is_string($editorName) || !$editors->has($editorName)) {
                continue;
            }

            $editor = $editors->get($editorName);
            $entity = $editor->getBlockRepository()->createEntity($block);
            $entity->setLocale($this->locale($editor));
            $entity->setLocaleFallbacks($editor->localeFallbacks());
            $entity->setEditable(false);
            $entities[] = [$editor, $entity];
        }

        usort($entities, static fn (array $a, array $b): int => $a[1]->sortorder() <=> $b[1]->sortorder());

        $blocks = [];

        foreach ($entities as [$editor, $entity]) {
            $blocks[] = $editor->getBlockFactory()->createBlockFromEntity($entity);
        }

        return $blocks;
    }

    /**
     * Returns the locale of the editor, the same as for blocks placed in positions.
     *
     * @param EditorInterface $editor
     * @return string
     * @psalm-suppress UndefinedInterfaceMethod
     */
    protected function locale(EditorInterface $editor): string
    {
        $repository = $editor->getBlockRepository();

        if ($repository instanceof LocalesAware) {
            return $repository->getLocale();
        }

        return $editor->locale();
    }
}