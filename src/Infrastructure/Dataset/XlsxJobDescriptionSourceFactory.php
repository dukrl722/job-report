<?php

declare(strict_types = 1);

namespace JobFilter\Infrastructure\Dataset;

use JobFilter\Application\Ranking\CompositeJobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionSource;
use JobFilter\Application\Ranking\JobDescriptionsUnavailable;

final readonly class XlsxJobDescriptionSourceFactory
{
    #[\NoDiscard]
    public function fromPath(string $path): JobDescriptionSource
    {
        if (!is_dir($path)) {
            return new XlsxJobDescriptionSource($path);
        }

        $workbooks = glob(rtrim($path, '/') . '/*.xlsx');

        if ($workbooks === false || $workbooks === []) {
            throw JobDescriptionsUnavailable::noWorkbooks($path);
        }

        return new CompositeJobDescriptionSource(...array_map(
            static fn(string $workbook): JobDescriptionSource => new XlsxJobDescriptionSource($workbook),
            $workbooks,
        ));
    }
}
