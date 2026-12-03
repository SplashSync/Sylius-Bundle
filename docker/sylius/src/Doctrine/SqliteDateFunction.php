<?php

/*
 *  This file is part of SplashSync Project.
 *
 *  Copyright (C) Splash Sync  <www.splashsync.com>
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *  For the full copyright and license information, please view the LICENSE
 *  file that was distributed with this source code.
 */

namespace App\Doctrine;

use Doctrine\DBAL\Platforms\SqlitePlatform;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;

/**
 * SQLite support for Sylius DQL date functions (YEAR, MONTH, DAY, WEEK, HOUR).
 *
 * Sylius 1.x date functions only support MySQL & PostgreSQL (admin dashboard
 * statistics). Doctrine builds this node with the DQL function name: on SQLite
 * it renders a STRFTIME() call, on any other platform it delegates to the
 * original Sylius function.
 */
final class SqliteDateFunction extends FunctionNode
{
    /**
     * SQLite STRFTIME() formats, by DQL function name.
     *
     * @var array<string, string>
     */
    private const FORMATS = array(
        "YEAR" => "%Y",
        "MONTH" => "%m",
        "DAY" => "%d",
        "WEEK" => "%W",
        "HOUR" => "%H",
    );

    /**
     * Original Sylius DQL function, used for parsing & non SQLite platforms.
     *
     * @var FunctionNode
     */
    private FunctionNode $sylius;

    /**
     * @param string $name DQL function name
     */
    public function __construct($name)
    {
        parent::__construct($name);
        /** @var class-string<FunctionNode> $class */
        $class = "Sylius\\Bundle\\CoreBundle\\Doctrine\\DQL\\".ucfirst(strtolower($name));
        $this->sylius = new $class($name);
    }

    /**
     * @inheritDoc
     */
    public function parse(Parser $parser): void
    {
        $this->sylius->parse($parser);
    }

    /**
     * @inheritDoc
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        $format = self::FORMATS[strtoupper($this->name)] ?? null;
        if (!$format || !$sqlWalker->getConnection()->getDatabasePlatform() instanceof SqlitePlatform) {
            return $this->sylius->getSql($sqlWalker);
        }

        return sprintf(
            "CAST(STRFTIME('%s', %s) AS INTEGER)",
            $format,
            $sqlWalker->walkArithmeticPrimary($this->sylius->date)
        );
    }
}
