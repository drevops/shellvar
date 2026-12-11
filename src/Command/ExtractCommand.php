<?php

declare(strict_types=1);

namespace DrevOps\Shellvar\Command;

use DrevOps\Shellvar\Config\Config;
use DrevOps\Shellvar\Extractor\ExtractorManager;
use DrevOps\Shellvar\Filter\FilterManager;
use DrevOps\Shellvar\Formatter\FormatterManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class ExtractCommand.
 *
 * Extracts variables from shell scripts.
 */
class ExtractCommand extends Command {

  /**
   * The config.
   *
   * @var \DrevOps\Shellvar\Config\Config
   */
  protected $config;

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->setName('extract')
      ->setDescription('Extract variables from shell scripts.');

    $this->config = new Config();

    /** @var array<class-string<\DrevOps\Shellvar\AbstractManager>> $classes */
    $classes = [
      ExtractorManager::class,
      FilterManager::class,
      FormatterManager::class,
    ];

    foreach ($classes as $class) {
      $instance = $class::getInstance($this->config);
      foreach ($instance->getAllConsoleArguments() as $argument) {
        if (!$this->getDefinition()->hasArgument($argument->getName())) {
          $this->getDefinition()->addArgument($argument);
        }
      }
      foreach ($instance->getAllConsoleOptions() as $option) {
        if (!$this->getDefinition()->hasOption($option->getName())) {
          $this->getDefinition()->addOption($option);
        }
      }
    }
  }

  /**
   * Execute the command.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The output.
   *
   * @return int
   *   The command exit code.
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $this->config->setAll($input->getArguments(), $input->getOptions());

    $variables = ExtractorManager::getInstance()->extract();

    $variables = FilterManager::getInstance()->filter($variables);

    $formatted_output = FormatterManager::getInstance()->format($variables);

    $output->write($formatted_output);

    return Command::SUCCESS;
  }

}
