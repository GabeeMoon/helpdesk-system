<?php

namespace App\Dto;

use App\Enum\TicketPriority;
use App\Enum\TicketStatus;

class TicketFilter
{
    public ?string $q = null;
    public ?TicketStatus $status = null;
    public ?TicketPriority $priority = null;
    public ?int $categoryId = null;
    public ?int $assigneeId = null;
    public bool $overdueOnly = false;
    public string $scope = 'all'; // all, mine, created, assigned
    public string $sort = 'updated_desc'; // updated_desc, created_desc, created_asc, due_asc, priority_desc

    /**
     * @param array<string, mixed> $params
     */
    public static function fromArray(array $params): self
    {
        $filter = new self();
        $filter->q = isset($params['q']) && trim((string) $params['q']) !== '' ? trim((string) $params['q']) : null;
        $filter->status = isset($params['status']) ? TicketStatus::tryFrom((string) $params['status']) : null;
        $filter->priority = isset($params['priority']) ? TicketPriority::tryFrom((string) $params['priority']) : null;
        $filter->categoryId = isset($params['category']) && is_numeric($params['category']) && (int) $params['category'] > 0 ? (int) $params['category'] : null;
        $filter->assigneeId = isset($params['assignee']) && is_numeric($params['assignee']) && (int) $params['assignee'] > 0 ? (int) $params['assignee'] : null;
        $filter->overdueOnly = filter_var($params['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $scope = (string) ($params['scope'] ?? 'all');
        $filter->scope = in_array($scope, ['all', 'mine', 'created', 'assigned'], true) ? $scope : 'all';

        $sort = (string) ($params['sort'] ?? 'updated_desc');
        $filter->sort = in_array($sort, ['updated_desc', 'created_desc', 'created_asc', 'due_asc', 'priority_desc'], true) ? $sort : 'updated_desc';

        return $filter;
    }

    /**
     * @return array<string, string|int>
     */
    public function toQueryParams(): array
    {
        $params = [];
        if ($this->q !== null) {
            $params['q'] = $this->q;
        }
        if ($this->status !== null) {
            $params['status'] = $this->status->value;
        }
        if ($this->priority !== null) {
            $params['priority'] = $this->priority->value;
        }
        if ($this->categoryId !== null) {
            $params['category'] = $this->categoryId;
        }
        if ($this->assigneeId !== null) {
            $params['assignee'] = $this->assigneeId;
        }
        if ($this->overdueOnly) {
            $params['overdue'] = '1';
        }
        if ($this->scope !== 'all') {
            $params['scope'] = $this->scope;
        }
        if ($this->sort !== 'updated_desc') {
            $params['sort'] = $this->sort;
        }

        return $params;
    }
}
