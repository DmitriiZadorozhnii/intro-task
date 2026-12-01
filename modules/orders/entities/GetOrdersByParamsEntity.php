<?php

namespace orders\entities;

class GetOrdersByParamsEntity
{
    /**
     * @param int|null $status
     * @param int|null $mode
     * @param int|null $serviceId
     * @param string|null $search
     * @param int|null $searchType
     */
    public function __construct(
        public ?int $status,
        public ?int $mode,
        public ?int $serviceId,
        public ?string $search,
        public ?int $searchType,
    ) {
    }

    public function getStatus(): ?int
    {
        return $this->status;
    }

    public function getMode(): ?int
    {
        return $this->mode;
    }

    public function getServiceId(): ?int
    {
        return $this->serviceId;
    }

    public function getSearch(): ?string
    {
        return $this->search;
    }

    public function getSearchType(): ?int
    {
        return $this->searchType;
    }
}
