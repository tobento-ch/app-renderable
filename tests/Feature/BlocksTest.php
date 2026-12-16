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

namespace Tobento\App\Renderable\Test\Feature;

use Tobento\App\AppInterface;
use Tobento\App\Block\Boot\Block;
use Tobento\App\Renderable\Blocks;
use Tobento\App\Renderable\Boot\Renderable;
use Tobento\Service\Renderable\Renderables;

class BlocksTest extends \Tobento\App\Testing\TestCase
{
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(Renderable::class);
        return $app;
    }

    public function testBlocksAreRenderedSortedAndUneditable()
    {
        $this->getApp()->boot(Block::class);
        $this->bootingApp();

        $renderables = new Renderables(
            mapping: ['content' => 'blocks'],
            attributes: [
                'content' => [
                    ['id' => 2, 'editor' => 'default', 'type' => 'text', 'sortorder' => 2, 'translation' => ['en' => '<p>Second</p>']],
                    ['id' => 1, 'editor' => 'default', 'type' => 'text', 'sortorder' => 1, 'translation' => ['en' => '<p>First</p>']],
                ],
            ],
        );

        $blocks = $renderables->get('content');
        $html = $blocks->render();

        $this->assertInstanceof(Blocks::class, $blocks);
        $this->assertCount(2, $blocks->blocks());
        $this->assertStringContainsString('<div class="blocks">', $html);
        $this->assertStringContainsString('<div class="block block-text content"><p>First</p></div>', $html);
        $this->assertStringNotContainsString('data-editor', $html);
        $this->assertTrue(strpos($html, 'First') < strpos($html, 'Second'));
    }

    public function testBlocksOfNotExistingEditorAreSkipped()
    {
        $this->getApp()->boot(Block::class);
        $this->bootingApp();

        $renderables = new Renderables(
            mapping: ['content' => 'blocks'],
            attributes: [
                'content' => [
                    ['id' => 1, 'editor' => 'default', 'type' => 'text', 'translation' => ['en' => '<p>Lorem</p>']],
                    ['id' => 2, 'editor' => 'not-exists', 'type' => 'text', 'translation' => ['en' => '<p>Ipsum</p>']],
                    ['id' => 3, 'type' => 'text', 'translation' => ['en' => '<p>Dolor</p>']],
                ],
            ],
        );

        $html = $renderables->get('content')->render();

        $this->assertStringContainsString('Lorem', $html);
        $this->assertStringNotContainsString('Ipsum', $html);
        $this->assertStringNotContainsString('Dolor', $html);
    }

    public function testBlocksRenderNothingIfAllBlocksAreSkipped()
    {
        $this->getApp()->boot(Block::class);
        $this->bootingApp();

        $renderables = new Renderables(
            mapping: ['content' => 'blocks'],
            attributes: [
                'content' => [
                    ['id' => 1, 'editor' => 'not-exists', 'type' => 'text'],
                ],
            ],
        );

        $this->assertInstanceof(Blocks::class, $renderables->get('content'));
        $this->assertSame('', $renderables->get('content')->render());
    }

    public function testValueReturnsStoredBlocks()
    {
        $this->getApp()->boot(Block::class);
        $this->bootingApp();

        $stored = [
            ['id' => 1, 'editor' => 'default', 'type' => 'text', 'translation' => ['en' => '<p>Lorem</p>']],
        ];

        $renderables = new Renderables(mapping: ['content' => 'blocks'], attributes: ['content' => $stored]);

        $this->assertSame($stored, $renderables->get('content')->value());
    }

    public function testEmptyOrInvalidValueRendersNothing()
    {
        $this->getApp()->boot(Block::class);
        $this->bootingApp();
        
        $renderables = new Renderables(
            mapping: ['empty' => 'blocks', 'invalid' => 'blocks'],
            attributes: ['empty' => [], 'invalid' => 'lorem'],
        );
        
        $this->assertInstanceof(Blocks::class, $renderables->get('empty'));
        $this->assertSame('', $renderables->get('empty')->render());
        $this->assertInstanceof(Blocks::class, $renderables->get('invalid'));
        $this->assertSame('', $renderables->get('invalid')->render());
        $this->assertSame([], $renderables->get('invalid')->value());
    }
    
    public function testRendersNothingWithoutAppBlock()
    {
        $this->bootingApp();
        
        $stored = [
            ['id' => 1, 'editor' => 'default', 'type' => 'text', 'translation' => ['en' => '<p>Lorem</p>']],
        ];
        
        $renderables = new Renderables(mapping: ['content' => 'blocks'], attributes: ['content' => $stored]);
        
        $this->assertInstanceof(Blocks::class, $renderables->get('content'));
        $this->assertSame('', $renderables->get('content')->render());
        $this->assertSame($stored, $renderables->get('content')->value());
    }
    
    public function testGetAsReturnsBlocksWithoutAppBlock()
    {
        $this->bootingApp();
        
        $renderables = new Renderables(mapping: [], attributes: ['content' => []]);
        
        $blocks = $renderables->getAs(name: 'content', class: Blocks::class, type: 'blocks');
        
        $this->assertInstanceof(Blocks::class, $blocks);
        $this->assertSame('', $blocks->render());
    }
    
    public function testWithViewNameMethodReturnsNewInstance()
    {
        $this->bootingApp();
        
        $renderables = new Renderables(mapping: ['content' => 'blocks'], attributes: ['content' => []]);
        
        $blocks = $renderables->getAs(name: 'content', class: Blocks::class, type: 'blocks');
        $blogBlocks = $blocks->withViewName(viewName: 'blog/blocks');
        
        $this->assertNotSame($blocks, $blogBlocks);
        $this->assertSame('block/blocks', $blocks->viewName());
        $this->assertSame('blog/blocks', $blogBlocks->viewName());
    }
}