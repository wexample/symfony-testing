<?php

namespace Wexample\SymfonyTesting\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Controller\AbstractEntityController;
use Wexample\SymfonyTesting\Traits\ControllerSyntaxTestCaseTrait;

/**
 * The controllers of an application scanned as the trait does it, on a small
 * `src/` written for the test: one entity, its controller.
 */
class ControllerSyntaxTestCaseTraitTest extends TestCase
{
    use ControllerSyntaxTestCaseTrait;

    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/controller_syntax_' . bin2hex(random_bytes(4)) . '/';

        mkdir($this->projectDir . 'src/Controller/Entity', recursive: true);
        mkdir($this->projectDir . 'src/Entity');

        file_put_contents($this->projectDir . 'src/Entity/SyntaxParcel.php', <<<'PHP'
<?php

namespace App\Entity;

class SyntaxParcel
{
}
PHP);
        file_put_contents($this->projectDir . 'src/Controller/Entity/SyntaxParcelController.php', sprintf(<<<'PHP'
<?php

namespace App\Controller\Entity;

class SyntaxParcelController extends \%s
{
    public static function getEntityClassName(): string
    {
        return \App\Entity\SyntaxParcel::class;
    }
}
PHP, AbstractEntityController::class));

        // Not under the autoloader of the package: an application's are.
        require_once $this->projectDir . 'src/Entity/SyntaxParcel.php';
        require_once $this->projectDir . 'src/Controller/Entity/SyntaxParcelController.php';
    }

    protected function tearDown(): void
    {
        unlink($this->projectDir . 'src/Controller/Entity/SyntaxParcelController.php');
        unlink($this->projectDir . 'src/Entity/SyntaxParcel.php');
        rmdir($this->projectDir . 'src/Controller/Entity');
        rmdir($this->projectDir . 'src/Controller');
        rmdir($this->projectDir . 'src/Entity');
        rmdir($this->projectDir . 'src');
        rmdir($this->projectDir);
    }

    public function testAControllerOfAnEntityExtendingTheEntityControllerPasses(): void
    {
        $this->scanControllerFolder('Controller');
    }

    public function getProjectDir(): string
    {
        return $this->projectDir;
    }

    protected function getSrcDir(): string
    {
        return realpath($this->projectDir . 'src') . '/';
    }
}
