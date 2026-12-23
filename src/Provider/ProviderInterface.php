<?php

namespace ByTIC\Migrations\Provider;

use Symfony\Component\Console\Output\OutputInterface;

interface ProviderInterface
{
    public function run(string $command, array $arguments, OutputInterface $output): int;
}
