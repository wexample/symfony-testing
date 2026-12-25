<?php

namespace Wexample\SymfonyTesting\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyTesting\Traits\Parsing\InlineJsonVarExtractorTrait;

class InlineJsonVarExtractorTest extends TestCase
{
    use InlineJsonVarExtractorTrait;

    public function testAValueIsReadUpToItsClosingBrace(): void
    {
        $content = '<script>window.appRegistry.layoutRenderData = {"a":"x; }","b":{"c":[1,2]}}; var next = {"d":2};</script>';

        $this->assertSame(
            ['a' => 'x; }', 'b' => ['c' => [1, 2]]],
            $this->extractInlineJsonAssignment($content, 'layoutRenderData')
        );
        $this->assertSame([], $this->extractInlineJsonAssignment($content, 'missing'));
    }

    public function testAnEscapedQuoteDoesNotEndItsString(): void
    {
        // A title holding a double quote is enough: `\"` is still inside.
        $content = 'layoutRenderData = {"a":"x\"y","b":{"c":1},"path":"C:\\\\"}; var next = {"d":2};';

        $this->assertSame(
            ['a' => 'x"y', 'b' => ['c' => 1], 'path' => 'C:\\'],
            $this->extractInlineJsonAssignment($content, 'layoutRenderData')
        );
    }
}
