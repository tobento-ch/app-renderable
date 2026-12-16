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

use Tobento\App\Block\BlockInterface;
use Tobento\Service\Renderable\RenderableInterface;
use Tobento\Service\View\ViewInterface;

/**
 * Renders stored blocks of the app-block editors.
 *
 * The blocks are rendered with the blocks view of app-block,
 * so its css asset must be added by the view rendering the page.
 */
class Blocks implements RenderableInterface
{
    /**
     * Create a new Blocks.
     *
     * @param array<array-key, BlockInterface> $blocks The created blocks, sorted.
     * @param array<array-key, mixed> $value The stored blocks.
     * @param ViewInterface $view
     * @param string $viewName The view rendering the blocks.
     */
    public function __construct(
        protected array $blocks,
        protected array $value,
        protected ViewInterface $view,
        protected string $viewName = 'block/blocks',
    ) {}

    /**
     * Returns a new instance with the given view rendering the blocks.
     *
     * @param string $viewName
     * @return static
     */
    public function withViewName(string $viewName): static
    {
        $new = clone $this;
        $new->viewName = $viewName;
        return $new;
    }

    /**
     * Returns the created blocks.
     *
     * @return array<array-key, BlockInterface>
     */
    public function blocks(): array
    {
        return $this->blocks;
    }

    /**
     * Returns the view rendering the blocks.
     *
     * @return string
     */
    public function viewName(): string
    {
        return $this->viewName;
    }

    /**
     * Returns the rendered blocks, or an empty string if there are no blocks.
     *
     * @return string
     */
    public function render(): string
    {
        if (empty($this->blocks())) {
            return '';
        }

        return $this->view->render(
            view: $this->viewName(),
            data: ['blocks' => $this->blocks()],
        );
    }

    /**
     * Returns the stored blocks, or an empty array if the stored value is not valid.
     *
     * @return mixed
     */
    public function value(): mixed
    {
        return $this->value;
    }

    /**
     * Get content as a string of HTML.
     *
     * @return string
     */
    public function toHtml(): string
    {
        return $this->render();
    }

    /**
     * Stringable: returns the rendered output.
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->render();
    }
}