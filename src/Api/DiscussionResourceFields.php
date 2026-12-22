<?php

/*
 * This file is part of datlechin/flarum-add-like-controls.
 *
 * Copyright (c) 2021 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\AddLikeControls\Api;

use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;

class DiscussionResourceFields
{
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('unread')
                ->description('Write-only: set to true to mark the discussion as unread for you.')
                ->visible(false)
                ->writable(fn (Discussion $discussion, Context $context) => $context->updating())
                ->set(function (Discussion $discussion, bool $unread, Context $context) {
                    if (! $unread) {
                        return;
                    }

                    $discussion->afterSave(function (Discussion $discussion) use ($context) {
                        $state = $discussion->stateFor($context->getActor());
                        $state->last_read_post_number = 0;
                        $state->last_read_at = null;
                        $state->save();

                        $discussion->setRelation('state', $state);
                    });
                }),
        ];
    }
}
