<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\system\exception\SystemException;
use wcf\system\template\TemplateEngine;
use wcf\system\template\TemplateScriptingCompiler;

final class TemplateCompilerTest extends TestCase
{
    private TemplateEngine $engine;

    protected function setUp(): void
    {
        $this->engine = Environment::create(TemplateEngine::class, [
            'pluginNamespace' => 'wcf\system\template\plugin\\',
        ]);
    }

    public function testOutputIsEncoded(): void
    {
        $value = '<b title="\'">&amp;';

        $this->assertSame('&lt;b title=&quot;&#039;&quot;&gt;&amp;amp;', $this->render('{$x}', ['x' => $value]));
        $this->assertSame($value, $this->render('{unsafe:$x}', ['x' => $value]));
        $this->assertSame($value, $this->render('{@$x}', ['x' => $value]));
        $this->assertSame('1,234', $this->render('{#$x}', ['x' => 1234]));
    }

    public function testJsonCannotTerminateTheScriptElement(): void
    {
        $value = '</script><!--<script>\'"&';
        $json = $this->render('{unsafe:$x|json}', ['x' => $value]);

        $this->assertSame(0, \preg_match('~[<>&\']~', $json), $json);
        $this->assertSame($value, \json_decode($json));
    }

    public function testExpressionsCannotContainCode(): void
    {
        $templates = [
            '{$x|phpinfo}',
            '{"id"|exec}',
            '{exec("id")}',
            '{if exec("id")}{/if}',
            '{$x->x;exec()}',
            '{$x->`id`}',
            '{$x\'exec\'}',
            '{assign var=x value=$x\'];exec();\'}',
        ];
        foreach ($templates as $template) {
            $this->assertThrows(SystemException::class, fn() => $this->compile($template), $template);
        }
    }

    public function testPhpTagsAreNotExecuted(): void
    {
        foreach (['<?php echo 1 + 1; ?>', '<?= 1 + 1 ?>', '<? echo 1 + 1 ?>'] as $template) {
            $this->assertSame($template, $this->render($template));
        }
    }

    private function compile(string $template): string
    {
        return (new TemplateScriptingCompiler($this->engine))->compileString('test', $template)['template'];
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function render(string $template, array $variables = []): string
    {
        return $this->engine->fetchString($this->compile($template), $variables);
    }
}
