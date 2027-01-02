<?php

namespace App\Support;

/** The pages of the administration, by subject: for the menu beside them and for the overview. */
class AdminPages
{
    /** @return array<string, array{string, array<string, string>}> an icon and the pages, by the title of the group */
    public static function groups(): array
    {
        return [
            __('People and access') => ['people', ['admin.access' => __('Access and custodians'), 'admin.joining' => __('Joining and privacy')]],
            __('The family record') => ['tree', ['admin.list' => __('Import a family list'), 'admin.questions' => __('Questions about the record'), 'admin.men-and-women' => __('Men and women'), 'admin.words' => __('Words for relatives'), 'admin.removed' => __('Removed people')]],
            __('The site') => ['site', ['admin.site' => __('Name and language'), 'admin.parts' => __('Parts of the site'), 'admin.front-page' => __('Front page'), 'admin.credits' => __('Credits')]],
            __('The family book') => ['records', ['admin.sales' => __('Book sales'), 'admin.books' => __('Paid family books'), 'admin.history' => __('History in the book')]],
            __('Messages and AI') => ['mail', ['admin.email' => __('Email'), 'admin.notifications' => __('Notifications'), 'admin.ai' => __('AI help')]],
            __('Backups and updates') => ['privacy', ['admin.backups' => __('Backups'), 'admin.updates' => __('Updates')]],
        ];
    }
}
