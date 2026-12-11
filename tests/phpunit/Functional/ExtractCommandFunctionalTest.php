<?php

declare(strict_types=1);

namespace DrevOps\Shellvar\Tests\Functional;

use DrevOps\Shellvar\AbstractManager;
use DrevOps\Shellvar\Command\ExtractCommand;
use DrevOps\Shellvar\Extractor\AbstractExtractor;
use DrevOps\Shellvar\Extractor\ExtractorManager;
use DrevOps\Shellvar\Extractor\ShellExtractor;
use DrevOps\Shellvar\Filter\AbstractFilter;
use DrevOps\Shellvar\Filter\ExcludeFromFileFilter;
use DrevOps\Shellvar\Filter\ExcludeLocalFilter;
use DrevOps\Shellvar\Filter\ExcludePrefixFilter;
use DrevOps\Shellvar\Filter\FilterManager;
use DrevOps\Shellvar\Formatter\AbstractFormatter;
use DrevOps\Shellvar\Formatter\AbstractMarkdownFormatter;
use DrevOps\Shellvar\Formatter\CsvFormatter;
use DrevOps\Shellvar\Formatter\FormatterManager;
use DrevOps\Shellvar\Formatter\MarkdownTableFormatter;
use DrevOps\Shellvar\Utils;
use DrevOps\Shellvar\Variable\Variable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * Class ExtractCommandFunctionalTest.
 *
 * Functional tests for the extract command.
 */
#[CoversClass(AbstractExtractor::class)]
#[CoversClass(AbstractFilter::class)]
#[CoversClass(AbstractFormatter::class)]
#[CoversClass(AbstractManager::class)]
#[CoversClass(AbstractMarkdownFormatter::class)]
#[CoversClass(CsvFormatter::class)]
#[CoversClass(ExcludeFromFileFilter::class)]
#[CoversClass(ExcludeLocalFilter::class)]
#[CoversClass(ExcludePrefixFilter::class)]
#[CoversClass(ExtractCommand::class)]
#[CoversClass(ExtractorManager::class)]
#[CoversClass(FilterManager::class)]
#[CoversClass(FormatterManager::class)]
#[CoversClass(MarkdownTableFormatter::class)]
#[CoversClass(ShellExtractor::class)]
#[CoversClass(Utils::class)]
#[CoversClass(Variable::class)]
#[Group('scripts')]
class ExtractCommandFunctionalTest extends FunctionalTestCase {

  /**
   * Tests that each command instance runs with its own options.
   */
  #[RunInSeparateProcess]
  public function testInstancesUseOwnOptions(): void {
    $first = implode(PHP_EOL, $this->runExecute(ExtractCommand::class, [
      '--exclude-prefix' => ['VAR1'],
      '--format' => 'csv',
      'paths' => [self::fixtureFile('test-data.bash')],
    ]));

    $this->assertStringContainsString('VAR2', $first);
    $this->assertStringNotContainsString('VAR11', $first);
    $this->assertStringNotContainsString('|', $first);

    $second = implode(PHP_EOL, $this->runExecute(ExtractCommand::class, [
      '--format' => 'md-table',
      'paths' => [self::fixtureFile('test-data.bash')],
    ]));

    $this->assertStringContainsString('VAR2', $second);
    $this->assertStringContainsString('VAR11', $second);
    $this->assertStringContainsString('|', $second);
  }

}
