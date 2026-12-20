<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29318d5dc95b6 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename memory reactions to the event set';
    }

    public function up(): void
    {
        $this->addSql("UPDATE `memory_reaction` SET `type` = CASE `type` WHEN 'like' THEN 'party' WHEN 'laugh' THEN 'party' WHEN 'love' THEN 'thanks' WHEN 'clap' THEN 'thanks' WHEN 'wow' THEN 'amazed' ELSE `type` END");
    }

    public function down(): void
    {
        $this->addSql("UPDATE `memory_reaction` SET `type` = CASE `type` WHEN 'party' THEN 'like' WHEN 'cheers' THEN 'like' WHEN 'thanks' THEN 'love' WHEN 'moved' THEN 'love' WHEN 'amazed' THEN 'wow' ELSE `type` END");
    }
}
