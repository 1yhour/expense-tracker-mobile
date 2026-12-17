# Transaction History API

## Endpoint

```http
GET /api/transactions
Authorization: Bearer <access_token>
Accept: application/json
```

Authentication uses the existing JWT access token returned by `POST /api/auth/login` in the `access_token` field.

All query parameters are optional. Omitted parameters return page 1 with 20 transactions. Filters combine with AND. Results only include the authenticated user's non-deleted transactions and are always ordered by `transaction_date DESC, id DESC`.

## Query parameters

| Name | Type | Required | Rules / behavior |
|---|---|---:|---|
| `search` | string | No | Max 255 characters. Trimmed; blank terms are ignored. Case-insensitive substring match on `description`. `%`, `_`, and `\` are treated literally. Null descriptions do not match. |
| `type` | string | No | Must be `income` or `expense`. |
| `category_id` | integer | No | Single category ID. Must be predefined (`user_id = null`) or owned by the current user, and not soft-deleted. Otherwise `422`. |
| `date_from` | date | No | Format `YYYY-MM-DD`. Inclusive lower bound on `transaction_date`. |
| `date_to` | date | No | Format `YYYY-MM-DD`. Inclusive upper bound on `transaction_date`. Must be greater than or equal to `date_from`. |
| `page` | integer | No | Minimum `1`; default `1`. A page beyond `last_page` returns `200` with empty `data`. |
| `per_page` | integer | No | `1`–`100`; default `20`. |

`sort` and `order` are not supported. Ordering is fixed.

## Example requests

```http
GET /api/transactions?page=2&per_page=20

GET /api/transactions?search=coffee&type=expense&category_id=1&date_from=2026-12-01&date_to=2026-12-31&page=1&per_page=20

GET /api/transactions?date_from=2026-12-01&date_to=2026-12-31
```

## Success response

Request: `GET http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=1`

```json
{
  "data": [
    {
      "id": 142,
      "type": "expense",
      "amount": 4.5,
      "transaction_date": "2026-12-16",
      "description": "Coffee with team",
      "category": {
        "id": 1,
        "name": "Food & Dining",
        "type": "expense",
        "icon": "restaurant",
        "color": "#FF6B6B",
        "is_predefined": true
      },
      "created_at": "2026-12-16T02:15:30.000000Z",
      "updated_at": "2026-12-16T02:15:30.000000Z"
    },
    {
      "id": 141,
      "type": "expense",
      "amount": 12.75,
      "transaction_date": "2026-12-15",
      "description": "Taxi to office",
      "category": {
        "id": 2,
        "name": "Transport",
        "type": "expense",
        "icon": "directions_car",
        "color": "#4ECDC4",
        "is_predefined": true
      },
      "created_at": "2026-12-15T09:40:00.000000Z",
      "updated_at": "2026-12-15T09:40:00.000000Z"
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=1",
    "last": "http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=3",
    "prev": null,
    "next": "http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "links": [
      { "url": null, "label": "&laquo; Previous", "active": false },
      { "url": "http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=1", "label": "1", "active": true },
      { "url": "http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=2", "label": "2", "active": false },
      { "url": "http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=3", "label": "3", "active": false },
      { "url": "http://localhost:8000/api/transactions?type=expense&date_from=2026-12-01&date_to=2026-12-31&per_page=2&page=2", "label": "Next &raquo;", "active": false }
    ],
    "path": "http://localhost:8000/api/transactions",
    "per_page": 2,
    "to": 2,
    "total": 5
  }
}
```

Use `data`, `meta.current_page`, `meta.last_page`, `meta.per_page`, `meta.total`, and `links.next`.

## Error responses

Invalid or inaccessible category:

```json
{
  "message": "The selected category is invalid or not accessible.",
  "errors": {
    "category_id": [
      "The selected category is invalid or not accessible."
    ]
  }
}
```

Invalid date range (`date_from=2026-12-31&date_to=2026-12-01`):

```json
{
  "message": "The end date must be after or equal to the start date.",
  "errors": {
    "date_to": [
      "The end date must be after or equal to the start date."
    ]
  }
}
```

Other validation failures (`type`, date format, `per_page > 100`, `page < 1`, missing or foreign category) use the same `{ "message", "errors" }` envelope with status `422`.

Unauthenticated requests return `401 {"message":"Unauthenticated."}`.

## Behavior notes

- Empty results return `200`, `data: []`, `meta.total: 0`, `meta.from: null`, `meta.to: null`, `meta.last_page: 1`, and null `links.prev` / `links.next`.
- Date bounds are inclusive. `date_from` equal to `date_to` includes that entire day. `transaction_date` is a calendar date with no timezone conversion.
- A valid category combined with a conflicting `type` returns `200` with empty data, not `422`.
- Soft-deleted transactions are excluded. A transaction whose category was soft-deleted still includes the nested category, but filtering by that deleted category returns `422`.
- `amount` is a JSON number with 2-decimal database precision; trailing zeros are not preserved (for example `1250.5`).
- Pagination is offset-based. New inserts between page requests can shift pages, so clients should de-duplicate by `id` when refreshing mid-scroll.
