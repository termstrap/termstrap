<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Renderer\CodeWrapper;
use Termstrap\Termstrap;
use Termstrap\Util;

final class CodeWrapperTest extends TestCase
{
    public function testSupportsLanguage(): void
    {
        $this->assertTrue(CodeWrapper::supportsLanguage('bash'));
        $this->assertTrue(CodeWrapper::supportsLanguage('sh'));
        $this->assertTrue(CodeWrapper::supportsLanguage('zsh'));
        $this->assertTrue(CodeWrapper::supportsLanguage('powershell'));
        $this->assertTrue(CodeWrapper::supportsLanguage('ps1'));
        $this->assertTrue(CodeWrapper::supportsLanguage('cmd'));
        $this->assertTrue(CodeWrapper::supportsLanguage('dockerfile'));

        $this->assertFalse(CodeWrapper::supportsLanguage(''));
        $this->assertFalse(CodeWrapper::supportsLanguage('php'));
        $this->assertFalse(CodeWrapper::supportsLanguage('yaml'));
        $this->assertFalse(CodeWrapper::supportsLanguage('json'));
    }

    public function testBashWrapsLongCommandWithBackslashAtTokenBoundaries(): void
    {
        $cmd = 'ssh gickers.sh repo deploy domain add my-app main my-app.example.com --service web --port 80';
        $wrapped = CodeWrapper::wrap($cmd, 60, 'bash');

        $lines = explode("\n", $wrapped);
        $this->assertCount(2, $lines);
        $this->assertSame('ssh gickers.sh repo deploy domain add my-app main \\', $lines[0]);
        $this->assertSame('  my-app.example.com --service web --port 80', $lines[1]);

        foreach ($lines as $l) {
            $this->assertLessThanOrEqual(60, Util::visualWidth($l));
        }
    }

    public function testBashPreservesQuotedStringsAndEscapedSpaces(): void
    {
        $cmd = 'git commit -m "feat: support quoted strings without splitting" --author="Jane Doe" path/my\\ file.txt';
        $wrapped = CodeWrapper::wrap($cmd, 60, 'bash');

        // Quoted string and escaped-space path must stay intact on a single line
        $this->assertStringContainsString('"feat: support quoted strings without splitting"', $wrapped);
        $this->assertStringContainsString('--author="Jane Doe"', $wrapped);
        $this->assertStringContainsString('path/my\\ file.txt', $wrapped);
    }

    public function testBashOmitsBackslashAfterImplicitContinuationOperators(): void
    {
        $cmd = 'curl -fsSL https://gickers.sh/install.sh | bash -s -- --yes';
        $wrapped = CodeWrapper::wrap($cmd, 44, 'bash');

        $lines = explode("\n", $wrapped);
        $this->assertSame('curl -fsSL https://gickers.sh/install.sh |', $lines[0]);
        $this->assertSame('  bash -s -- --yes', $lines[1]);
    }

    public function testBashWrapsCommentLinesWithCommentPrefix(): void
    {
        $comment = '# Deploy the application and attach the production domain automatically';
        $wrapped = CodeWrapper::wrap($comment, 45, 'bash');

        $lines = explode("\n", $wrapped);
        $this->assertGreaterThan(1, count($lines));
        foreach ($lines as $l) {
            $this->assertStringStartsWith('# ', $l);
            $this->assertStringNotContainsString('\\', $l);
            $this->assertLessThanOrEqual(45, Util::visualWidth($l));
        }
    }

    public function testBashDoesNotWrapInsideHeredoc(): void
    {
        $code = implode("\n", [
            'cat <<EOF > config.yml',
            'this is a very long line inside a heredoc that must never be wrapped with a backslash',
            'EOF',
        ]);
        $wrapped = CodeWrapper::wrap($code, 40, 'bash');

        $this->assertSame($code, $wrapped);
    }

    public function testPowerShellUsesBacktickContinuation(): void
    {
        $cmd = 'Invoke-WebRequest -Uri https://gickers.sh/setup.ps1 -OutFile setup.ps1 -UseBasicParsing';
        $wrapped = CodeWrapper::wrap($cmd, 55, 'powershell');

        $lines = explode("\n", $wrapped);
        $this->assertGreaterThan(1, count($lines));
        $this->assertStringEndsWith(' `', $lines[0]);
        $this->assertStringStartsWith('  ', $lines[1]);
    }

    public function testBatchUsesCaretContinuation(): void
    {
        $cmd = 'docker compose -f compose.prod.yml up --build --detach --remove-orphans';
        $wrapped = CodeWrapper::wrap($cmd, 50, 'cmd');

        $lines = explode("\n", $wrapped);
        $this->assertGreaterThan(1, count($lines));
        $this->assertStringEndsWith(' ^', $lines[0]);
        $this->assertStringStartsWith('  ', $lines[1]);
    }

    public function testDockerfileUsesBackslashContinuation(): void
    {
        $cmd = 'RUN apt-get update && apt-get install -y curl git ca-certificates --no-install-recommends';
        $wrapped = CodeWrapper::wrap($cmd, 55, 'dockerfile');

        $lines = explode("\n", $wrapped);
        $this->assertGreaterThan(1, count($lines));
        $this->assertStringContainsString('&&', $lines[0]);
    }

    public function testEndToEndMarkdownBashBlockRendersCopyPasteFriendlyOutput(): void
    {
        $md = "```bash\nssh gickers.sh repo deploy domain add my-app main my-app.example.com --service web --port 80\n```";
        $css = 'pre { margin: 0 !important; padding: 1em 2em !important; border-left: 3px solid !important; border-style: background !important; border-left-color: #7aa2f7 !important; white-space: pre-wrap !important; }';

        $termstrap = new Termstrap();
        $out = $termstrap->render($md, [
            'width' => 70,
            'theme' => 'tokyonight',
            'stylesheets' => [$css],
            'markdown' => true,
            'wrap_code' => true,
        ]);

        $plain = Util::stripAnsi($out);
        $this->assertStringNotContainsString('┃', $plain);
        $this->assertStringContainsString('my-app main \\', $plain);
        $this->assertStringContainsString('  my-app.example.com --service web --port 80', $plain);
    }
}
