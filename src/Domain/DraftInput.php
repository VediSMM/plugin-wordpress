<?php

declare(strict_types=1);

namespace VediSMM\WordPress\Domain;

final class DraftInput
{
    public readonly string $title;
    public readonly string $content;
    public readonly ?string $link;
    /** @var array<int,int> */
    public readonly array $accountIds;
    /** @var array<int,int> */
    public readonly array $groupIds;
    /** @var array<int,int> */
    public readonly array $mediaIds;
    public readonly bool $shortenLinks;
    public readonly bool $addSource;

    /** @param array<int,mixed> $accountIds @param array<int,mixed> $groupIds @param array<int,mixed> $mediaIds */
    public function __construct(
        string $title,
        string $content,
        ?string $link,
        array $accountIds,
        array $groupIds,
        array $mediaIds,
        bool $shortenLinks = false,
        bool $addSource = false,
        public readonly bool $vkMessageButton = false
    ) {
        $this->title = Normalizer::title($title);
        $this->content = Normalizer::text($content);
        $this->link = Normalizer::url($link);
        $this->accountIds = Normalizer::positiveUniqueIds($accountIds);
        $this->groupIds = Normalizer::positiveUniqueIds($groupIds);
        $this->mediaIds = Normalizer::positiveUniqueIds($mediaIds);
        $this->shortenLinks = $shortenLinks;
        $this->addSource = $shortenLinks && $addSource;
    }

    /** @return array{title:string,content:string,link:?string,account_ids:array<int,int>,group_ids:array<int,int>,media_ids:array<int,int>,vk_message_button?:bool,options:array{tracking:array{shorten_links:bool,add_source:bool}}} */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'content' => $this->content,
            'link' => $this->link,
            'account_ids' => $this->accountIds,
            'group_ids' => $this->groupIds,
            'media_ids' => $this->mediaIds,
            ...($this->vkMessageButton ? ['vk_message_button' => true] : []),
            'options' => [
                'tracking' => [
                    'shorten_links' => $this->shortenLinks,
                    'add_source' => $this->addSource,
                ],
            ],
        ];
    }
}
