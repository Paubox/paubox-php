# Paubox PHP API Reference

## Email API (`Paubox\Paubox`)

Base URL: `https://api.paubox.com/v1/email`  
Authentication: `Authorization: Bearer {PAUBOX_API_KEY}`

---

### `sendMessage(Message $message): object`

Sends a HIPAA-compliant email.

**Parameters**

| Class | Method | Type | Required | Description |
|---|---|---|---|---|
| `Message` | `setRecipients($array)` | string[] | Yes | To addresses |
| `Message` | `setCc($array)` | string[] | No | CC addresses |
| `Message` | `setBcc($array)` | string[] | No | BCC addresses |
| `Message` | `setHeader(Header $h)` | `Header` | Yes | Subject, From, Reply-To |
| `Message` | `setContent(Content $c)` | `Content` | Yes | Plain/HTML body |
| `Message` | `setAttachments($array)` | `Attachment[]` | No | File attachments |
| `Message` | `setAllowNonTLS($bool)` | bool | No | Allow non-TLS delivery (default false) |
| `Message` | `setForceSecureNotification($str)` | `"true"\|"false"` | No | Force portal notification |
| `Header` | `setSubject($str)` | string | Yes | Email subject |
| `Header` | `setFrom($str)` | string | Yes | Sender address |
| `Header` | `setReplyTo($str)` | string | No | Reply-To address |
| `Content` | `setPlainText($str)` | string | No | Plain text body |
| `Content` | `setHtmlText($str)` | string | No | HTML body (base64-encoded automatically) |
| `Attachment` | `setFileName($str)` | string | Yes | File name |
| `Attachment` | `setContentType($str)` | string | Yes | MIME type |
| `Attachment` | `setContent($str)` | string | Yes | Base64-encoded file content |

**Returns** `stdClass` with:
```
sourceTrackingId  string   Use this to check delivery status
data              object
errors            array
```

**Throws** `\Exception` if `Header` or `Content` is null, or if the API returns an unparseable response.

---

### `getEmailDisposition(string $sourceTrackingId): object`

Checks the delivery and open status of a sent message.

**Returns** `stdClass` with:
```
sourceTrackingId  string
data
  message
    id                  string
    message_deliveries  array
      recipient         string
      status
        deliveryStatus  string
        deliveryTime    string
        openedStatus    string
        openedTime      string
errors  array
```

**Throws** `\Exception` if the API returns an unparseable response.

---

## Forms API (`Paubox\PauboxForms`)

Base URL: `https://api.paubox.com/v1/forms`  
Authentication: None for the public endpoints documented here; form-management endpoints use `Authorization: Bearer {PAUBOX_FORMS_API_KEY}` (see README)

---

### `getForm(string $formId): stdClass`

Retrieves the full definition of a form by UUID.

**Endpoint:** `GET /public/form_data/{form_id}`

**Parameters**

| Name | Type | Description |
|---|---|---|
| `$formId` | string (UUID) | UUID of the form to retrieve |

**Returns** `stdClass` with:
```
id                          string (UUID)
title                       string
description                 string|null
form_html                   string|null   Rendered HTML of the form
form_json                   object|null   Field schema
form_css                    string|null   Scoped CSS
vanity_url                  string|null
version                     int
active                      bool
customer_id                 int
signable                    bool
signature_confirmation_label string|null
submission_count            int
type                        string|null
deleted                     bool
archived                    bool
created_at                  string (ISO 8601)
updated_at                  string (ISO 8601)
```

**Throws** `\Exception` if the form is not found or the response is invalid.

---

### `submitForm(string $formId, FormSubmission $submission): true`

Submits a respondent's answers for a form.

**Endpoint:** `POST /api/forms/{form_id}/submissions`

Maximum request size: **250 MB** (to support file attachments).

**Parameters**

| Class | Method | Type | Required | Description |
|---|---|---|---|---|
| `FormSubmission` | `setFormData($array)` | array | Yes | Key-value pairs matching the form's `form_json` schema |
| `FormSubmission` | `setAttachments($array)` | `FormAttachment[]` | No | File attachments |
| `FormAttachment` | `setName($str)` | string | Yes | Filename |
| `FormAttachment` | `setContent($str)` | string | Yes | Base64-encoded file content |

**Returns** `true` on success (HTTP 201).

**Throws** `\Exception` on failure:
- HTTP 400 — `form_data` field is missing
- HTTP 404 — form not found

**Forms that require hCaptcha:** only a person on the form page can pass that check. For such a form, `submitForm` sends the response with the client's API key instead (the constructor argument or `PAUBOX_FORMS_API_KEY`). The key needs the `forms` scope and access to the form, and is sent only when the form asks for it. Without such a key nothing is submitted, and `PauboxFormsException` reports HTTP 422.

---

## Webhooks API (`Paubox\PauboxWebhooks`)

Base URL: `https://api.paubox.com/v1/webhooks`  
Authentication: `Authorization: Bearer {PAUBOX_WEBHOOKS_API_KEY}`

A webhook endpoint is a URL you own that Paubox notifies when something happens. These methods
manage those subscriptions: which URL to notify, and for which events.

Every request carries the `/endpoints` resource. The bare base is unrouted on the public gateway
by design: the rule is scoped to `/endpoints` so the producers' event-ingest route stays private.

The key is read from the constructor or the `PAUBOX_WEBHOOKS_API_KEY` environment variable, and
the base URL from `PAUBOX_WEBHOOKS_BASE_URL`. Which events a key may subscribe to follows from
its scopes; the SDK does not inspect them, so an event the key is not scoped for returns 403 and
an unrecognised one 422.

**Available events**

| Event | Fires when |
| --- | --- |
| `forms.submission.created` | A form submission is received |
| `api_mail_log_delivered` | An Email API message is delivered |
| `api_mail_log_opened` | A delivered message is opened |
| `api_mail_log_temporary_failure` | Delivery fails temporarily |
| `api_mail_log_permanent_failure` | Delivery fails permanently |
| `email.inbound.received` | Inbound mail is received |

The four Email API events keep their legacy `api_mail_log_` names, so a receiver written
against the old Email API webhooks keeps working unchanged. Note these are the names on
the wire: `delivered` or `failed` on their own are rejected as unknown.

The SDK does not check these names. The catalog lives in the service, so an event added
later works here without upgrading the SDK.

```php
$webhooks = new Paubox\PauboxWebhooks('YOUR-SCOPED-API-KEY');
```

---

### `listWebhookEndpoints(array $params = []): stdClass`

Lists the endpoints this key can act on. Endpoints carrying an event the key is not scoped for
are filtered out by the service.

**Endpoint:** `GET /endpoints`

**Parameters**

| Name | Type | Required | Description |
| --- | --- | --- | --- |
| `page` | int | No | 1-based page number |
| `items` | int | No | Page size |

Any other key is ignored rather than forwarded.

**Returns** the full document — `data` plus `page_info` — since a caller paginating needs both:

```json
{
  "data": [
    {
      "id": "2ec66c21-bf48-48eb-8d28-f80b2d6b77c7",
      "target_url": "https://example.com/paubox-webhook",
      "status": "active",
      "events": ["forms.submission.created"],
      "created_at": "2026-10-09T01:43:41.639968+00:00",
      "updated_at": "2026-10-09T01:43:41.639968+00:00"
    }
  ],
  "page_info": { "count": 1, "items": 50 }
}
```

`page_info->count` is the total number of matching endpoints, not the length of `data`.

---

### `createWebhookEndpoint(array $params): stdClass`

Subscribes a URL to one or more events.

**Endpoint:** `POST /endpoints`

**Parameters**

| Name | Type | Required | Description |
| --- | --- | --- | --- |
| `target_url` | string | Yes | An https URL resolving to a publicly routable address |
| `events` | string[] | Yes | Non-empty list of event names |

**Returns** the endpoint itself, unwrapped from its `data` envelope, carrying `signing_secret`:

```php
$endpoint = $webhooks->createWebhookEndpoint([
    'target_url' => 'https://example.com/paubox-webhook',
    'events'     => ['forms.submission.created'],
]);

$endpoint->signing_secret; // whsec_...
```

`signing_secret` is returned **only here**. It is absent from `getWebhookEndpoint` and
`listWebhookEndpoints` and cannot be read back: recovering from a lost secret means replacing
the endpoint.

Event names are not validated client-side — the catalog belongs to the service and grows without
an SDK release.

**Throws** `Paubox\Webhooks\PauboxWebhooksException`:
- HTTP 422 — missing or malformed `target_url`, an empty `events`, an unrecognised event, or a
  `target_url` that already has an endpoint
- HTTP 403 — an event this key is not scoped for

---

### `getWebhookEndpoint(string $id): stdClass`

**Endpoint:** `GET /endpoints/{id}`

**Parameters**

| Name | Type | Required | Description |
| --- | --- | --- | --- |
| `$id` | string | Yes | Endpoint UUID |

**Returns** the endpoint, unwrapped from its `data` envelope. The signing secret is not included.

**Throws** `PauboxWebhooksException` with HTTP 404 if no such endpoint exists, or it belongs to
another account. An id that is not UUID-shaped throws locally, before any request is sent.

---

### `updateWebhookEndpoint(string $id, array $params): stdClass`

A partial update: only the keys present in `$params` are sent, so changing the status leaves the
URL and events alone.

**Endpoint:** `PATCH /endpoints/{id}`

**Parameters**

| Name | Type | Required | Description |
| --- | --- | --- | --- |
| `target_url` | string | No | New delivery target |
| `status` | string | No | `active` or `disabled` |
| `events` | string[] | No | Replaces the list rather than adding to it |

At least one key is required.

```php
$endpoint = $webhooks->updateWebhookEndpoint($id, ['status' => 'disabled']);
```

`disabled` pauses deliveries without losing the subscription; `active` resumes them.

---

### `deleteWebhookEndpoint(string $id): bool`

**Endpoint:** `DELETE /endpoints/{id}`

**Returns** `true`. The service answers `204 No Content`, so there is no body to decode.

Deleting stops every event on that endpoint and discards its signing secret.

---

### Webhook errors

Every non-2xx response throws `Paubox\Webhooks\PauboxWebhooksException`. The service's own
message is promoted onto the exception message, since a bare status says nothing about which
field was wrong:

```php
use Paubox\Webhooks\PauboxWebhooksException;

try {
    $webhooks->createWebhookEndpoint($params);
} catch (PauboxWebhooksException $e) {
    $e->getStatusCode();   // 422
    $e->getMessage();      // createWebhookEndpoint failed: HTTP 422: target_url: ...
    $e->getUrl();
    $e->getResponseBody(); // raw response
}
```

A body that is not JSON leaves the message as just the status, with the raw body still on
`getResponseBody()`.

---

## Email API marketing resources (`Paubox\PauboxMarketing`)

Base URL: `https://api.paubox.com/v1/email`  
Authentication: `Authorization: Bearer {PAUBOX_API_KEY}`

Contacts, segments, topics, events, broadcasts, automations, imports, exports, templates,
suppressions and the audit log are part of the Paubox Email API. `PauboxMarketing` calls them on
the same base URL as `Paubox\Paubox`, with the same Email API key. A key with either the
`email_api` or the `marketing` scope works; there is no separate key.

The key is read from the constructor or the `PAUBOX_API_KEY` environment variable. The second
constructor argument overrides the base URL (a trailing slash is trimmed).

```php
$marketing = new Paubox\PauboxMarketing();                       // PAUBOX_API_KEY
$marketing = new Paubox\PauboxMarketing('YOUR-EMAIL-API-KEY');
$marketing = new Paubox\PauboxMarketing('KEY', 'https://api.staging.example/v1/email');
```

### Conventions

- **Arguments.** Request bodies are plain PHP arrays in the API's snake_case field names, sent as
  JSON exactly as given. Optional fields you leave out are not sent. Methods check the fields the
  contract requires before making a request and throw `PauboxMarketingException` if one is
  missing; a required field that is present with a `null` value is sent as `null`. Update
  methods throw on an empty array.
- **Ids.** Ids are UUIDs and are checked locally. Contacts can also be addressed by email, event
  definitions by name, templates by alias and suppressions by email; those values are
  percent-encoded into the path (a space becomes `%20`). Empty strings, `.` and `..` are
  rejected before any request, since they would point the request at a different resource.
- **Returns.** Every method returns the decoded JSON as a `stdClass`.
  - Creates and updates of contacts, contact properties, segments, topics, events, broadcasts
    and automations return `{"object": "<type>", "id": "<uuid>"}`.
  - Templates and template folders return the full object from create, update, publish,
    duplicate and revert. `createSuppression` returns the full suppression, `createExport`
    returns the full export (HTTP 202), and `createContactImport`,
    `createContactImportFromFile` and `startContactImport` return the full contact import.
  - Deletes return `{"object": "<type>", "id": "<uuid>", "deleted": true}`.
  - Status actions (send, cancel, stop, start) return the new status; starting an import returns
    the import; settings return the whole settings object.
- **Lists** return `{"object": "list", "has_more": bool, "data": [...]}`, newest first. Every
  list method takes `limit` (1-100, default 20), `after` (the last id you have, for the next,
  older page) and `before` (the first id you have, for the previous, newer page). `after` and
  `before` together are a 422. A query key a method doesn't know throws
  `\InvalidArgumentException` naming the key (so `['segmentId' => ...]` fails instead of
  listing everything), `null` values are skipped, booleans are sent as `true`/`false`, and array
  values are sent comma-separated.

```php
$page = $marketing->listContacts(['limit' => 100]);
while (true) {
    foreach ($page->data as $contact) {
        echo $contact->email, "\n";
    }
    if (!$page->has_more) {
        break;
    }
    $last = end($page->data);
    $page = $marketing->listContacts(['limit' => 100, 'after' => $last->id]);
}
```

### Contacts

| Method | Endpoint |
| --- | --- |
| `listContacts(array $params = [])` | `GET /contacts` (`segment_id`, `search`, `deleted`, `status`, paging) |
| `createContact(array $params)` | `POST /contacts` (`email` required) |
| `getContact(string $contact)` | `GET /contacts/{id or email}` |
| `updateContact(string $contact, array $params)` | `PATCH /contacts/{id or email}` |
| `deleteContact(string $contact)` | `DELETE /contacts/{id or email}` (soft delete, restorable for 30 days) |
| `restoreContact(string $contact)` | `POST /contacts/{id or email}/restore` |
| `listContactSegments(string $contact, array $params = [])` | `GET /contacts/{contact}/segments` |
| `addContactToSegment(string $contact, string $segmentId)` | `POST /contacts/{contact}/segments/{segment_id}` |
| `removeContactFromSegment(string $contact, string $segmentId)` | `DELETE /contacts/{contact}/segments/{segment_id}` |
| `listContactTopics(string $contact, array $params = [])` | `GET /contacts/{contact}/topics` |
| `updateContactTopics(string $contact, array $params)` | `PATCH /contacts/{contact}/topics` (`topics` required) |
| `listContactActivity(string $contact, array $params = [])` | `GET /contacts/{contact}/activity` (`type`, paging) |
| `getContactEngagement(string $contact)` | `GET /contacts/{contact}/engagement` |
| `listContactConsentHistory(string $contact, array $params = [])` | `GET /contacts/{contact}/consent-history` |

```php
$created = $marketing->createContact([
    'email'      => 'jane@example.com',
    'first_name' => 'Jane',
    'properties' => ['plan' => 'pro'],
]);
$contact = $marketing->getContact('jane@example.com');
$marketing->updateContactTopics('jane@example.com', [
    'topics' => [['id' => $topicId, 'subscription' => 'opt_out']],
]);
```

`properties` merges: a key you send is set, `null` clears it, and keys you leave out keep their
value. `unsubscribed: true` unsubscribes the contact from all marketing email; it never writes an
Email API suppression.

### Contact properties

| Method | Endpoint |
| --- | --- |
| `listContactProperties(array $params = [])` | `GET /contact-properties` |
| `createContactProperty(array $params)` | `POST /contact-properties` (`key`, `type` required) |
| `getContactProperty(string $id)` | `GET /contact-properties/{id}` |
| `updateContactProperty(string $id, array $params)` | `PATCH /contact-properties/{id}` |
| `deleteContactProperty(string $id)` | `DELETE /contact-properties/{id}` |

```php
$marketing->createContactProperty(['key' => 'plan', 'type' => 'string', 'fallback_value' => 'free']);
```

### Contact imports

| Method | Endpoint |
| --- | --- |
| `listContactImports(array $params = [])` | `GET /contacts/imports` (`status`, paging) |
| `createContactImport(array $params)` | `POST /contacts/imports`, JSON (`file_name`, `content_type`, `size_bytes` required) |
| `createContactImportFromFile(string $filePath, array $params = [])` | `POST /contacts/imports`, `multipart/form-data` (files up to 200 MB, starts at once) |
| `getContactImport(string $id)` | `GET /contacts/imports/{id}` |
| `previewContactImport(string $id)` | `GET /contacts/imports/{id}/preview` |
| `startContactImport(string $id, array $params)` | `POST /contacts/imports/{id}/start` (`column_map` required) |

For large files, create the import, `PUT` the file to the returned `upload->url` with
`upload->headers`, preview it, then start it:

```php
$import = $marketing->createContactImport([
    'file_name'    => 'contacts.csv',
    'content_type' => 'text/csv',
    'size_bytes'   => filesize('contacts.csv'),
]);
// PUT contacts.csv to $import->upload->url, then:
$preview = $marketing->previewContactImport($import->id);
$marketing->startContactImport($import->id, [
    'column_map'  => ['email' => 'Email', 'first_name' => 'First name'],
    'on_conflict' => 'upsert',
]);
```

Or send the file in one call. `column_map`, `segments` and `topics` may be given as arrays; they
are JSON-encoded into their form fields for you. The accepted keys are `column_map`,
`on_conflict`, `segments`, `topics` and `trigger_automations`; any other key throws
`\InvalidArgumentException`:

```php
$import = $marketing->createContactImportFromFile('contacts.csv', [
    'column_map' => ['email' => 'Email'],
    'trigger_automations' => false,
]);
```

### Segments

| Method | Endpoint |
| --- | --- |
| `listSegments(array $params = [])` | `GET /segments` (`type`, paging) |
| `createSegment(array $params)` | `POST /segments` (`name` required; omit `filter` for a static segment) |
| `previewSegment(array $params)` | `POST /segments/preview` (`filter` required) |
| `getSegmentMetrics(array $params = [])` | `GET /segments/metrics` (`metrics`, `dimensions`, `segment_id`) |
| `getSegment(string $id)` | `GET /segments/{id}` |
| `updateSegment(string $id, array $params)` | `PATCH /segments/{id}` |
| `deleteSegment(string $id)` | `DELETE /segments/{id}` |
| `listSegmentContacts(string $id, array $params = [])` | `GET /segments/{id}/contacts` |
| `addFormToSegment(string $id, string $formId)` | `POST /segments/{id}/forms` |
| `removeFormFromSegment(string $id, string $formId)` | `DELETE /segments/{id}/forms/{form_id}` |

```php
$filter = ['type' => 'and', 'rules' => [
    ['type' => 'rule', 'field' => 'contact.properties.plan', 'operator' => 'eq', 'value' => 'pro'],
]];
$preview = $marketing->previewSegment(['filter' => $filter]);
$segment = $marketing->createSegment(['name' => 'Pro plan', 'filter' => $filter]);
$marketing->addFormToSegment($segment->id, $formId);
```

`addFormToSegment` is how a Paubox Forms form is linked to a segment, replacing the legacy
`subscription_list_id`.

### Topics

| Method | Endpoint |
| --- | --- |
| `listTopics(array $params = [])` | `GET /topics` |
| `createTopic(array $params)` | `POST /topics` (`name`, `default_subscription` required) |
| `getTopic(string $id)` | `GET /topics/{id}` |
| `updateTopic(string $id, array $params)` | `PATCH /topics/{id}` |
| `deleteTopic(string $id)` | `DELETE /topics/{id}` |

```php
$topic = $marketing->createTopic(['name' => 'Product news', 'default_subscription' => 'opt_in']);
```

### Events

| Method | Endpoint |
| --- | --- |
| `listEvents(array $params = [])` | `GET /events` (`system`, `search`, paging) |
| `createEvent(array $params)` | `POST /events` (`name` required) |
| `sendEvent(array $params)` | `POST /events/send` (`event` required; one of `contact_id`, `email`, `segment_id`) |
| `getEvent(string $event)` | `GET /events/{id or name}` |
| `updateEvent(string $event, array $params)` | `PATCH /events/{id or name}` (`schema` required; `null` clears it) |
| `deleteEvent(string $event)` | `DELETE /events/{id or name}` |

```php
$marketing->createEvent(['name' => 'plan_upgraded', 'schema' => ['plan' => 'string', 'seats' => 'number']]);
$marketing->sendEvent([
    'event'   => 'plan_upgraded',
    'email'   => 'jane@example.com',
    'payload' => ['plan' => 'pro', 'seats' => 5],
]);
```

### Broadcasts

| Method | Endpoint |
| --- | --- |
| `listBroadcasts(array $params = [])` | `GET /broadcasts` (`status`, paging) |
| `createBroadcast(array $params)` | `POST /broadcasts` (`segment_id`, `from`, `subject` required; always a draft) |
| `getBroadcastMetrics(array $params = [])` | `GET /broadcasts/metrics` (`start_date`, `end_date`, `timezone`, `granularity`, `metrics`, `dimensions`, `broadcast_id`, `domain`) |
| `getBroadcast(string $id)` | `GET /broadcasts/{id}` |
| `updateBroadcast(string $id, array $params)` | `PATCH /broadcasts/{id}` |
| `deleteBroadcast(string $id)` | `DELETE /broadcasts/{id}` |
| `duplicateBroadcast(string $id)` | `POST /broadcasts/{id}/duplicate` |
| `getBroadcastAudience(string $id)` | `GET /broadcasts/{id}/audience` |
| `previewBroadcast(string $id, array $params = [])` | `POST /broadcasts/{id}/preview` |
| `sendBroadcastTest(string $id, array $params)` | `POST /broadcasts/{id}/test` (`to` required) |
| `sendBroadcast(string $id, array $params = [])` | `POST /broadcasts/{id}/send` (`scheduled_at`, `expected_recipients_count`) |
| `cancelBroadcast(string $id)` | `POST /broadcasts/{id}/cancel` |
| `listBroadcastRecipients(string $id, string $type, array $params = [])` | `GET /broadcasts/{id}/recipients` (`type` required; `email`, `bounce_type`, `url`, paging) |
| `listBroadcastClickedLinks(string $id, array $params = [])` | `GET /broadcasts/{id}/clicked-links` |

```php
$draft = $marketing->createBroadcast([
    'name'       => 'October update',
    'segment_id' => $segmentId,
    'from'       => 'news@example.com',
    'subject'    => 'What is new in October',
    'html'       => '<p>Hi {{contact.first_name}}</p><p><a href="{{{unsubscribe_url}}}">Unsubscribe</a></p>',
]);
$audience = $marketing->getBroadcastAudience($draft->id);
$marketing->sendBroadcast($draft->id, [
    'scheduled_at'              => 'in 2 hours',
    'expected_recipients_count' => $audience->recipients_count,
]);
$metrics = $marketing->getBroadcastMetrics(['broadcast_id' => [$draft->id]]);
```

### Automations

| Method | Endpoint |
| --- | --- |
| `listAutomations(array $params = [])` | `GET /automations` (`status`, paging) |
| `createAutomation(array $params)` | `POST /automations` (`name` required; always created `disabled`) |
| `getAutomationMetrics(array $params = [])` | `GET /automations/metrics` (`start_date`, `end_date`, `timezone`, `granularity`, `metrics`, `dimensions`, `automation_id`) |
| `getAutomation(string $id)` | `GET /automations/{id}` |
| `updateAutomation(string $id, array $params)` | `PATCH /automations/{id}` |
| `deleteAutomation(string $id)` | `DELETE /automations/{id}` |
| `duplicateAutomation(string $id)` | `POST /automations/{id}/duplicate` |
| `stopAutomation(string $id, array $params = [])` | `POST /automations/{id}/stop` (`cancel_runs`) |
| `listAutomationRuns(string $id, array $params = [])` | `GET /automations/{id}/runs` (`status`, `contact_id`, paging) |
| `getAutomationRun(string $id, string $runId)` | `GET /automations/{id}/runs/{run_id}` |

```php
$automation = $marketing->createAutomation([
    'name'  => 'Upgrade follow-up',
    'steps' => [
        ['key' => 'start', 'type' => 'trigger', 'config' => ['event_name' => 'plan_upgraded']],
        ['key' => 'follow_up', 'type' => 'send_email',
         'config' => ['template' => ['id' => $templateId], 'from' => 'news@example.com']],
    ],
    'connections' => [['from' => 'start', 'to' => 'follow_up', 'type' => 'default']],
]);
$marketing->updateAutomation($automation->id, ['status' => 'enabled']);
```

### Exports

| Method | Endpoint |
| --- | --- |
| `listExports(array $params = [])` | `GET /exports` |
| `createExport(array $params)` | `POST /exports` (`type` required) |
| `getExport(string $id)` | `GET /exports/{id}` |

```php
$export = $marketing->createExport(['type' => 'contacts', 'segment_id' => $segmentId]);
$export = $marketing->getExport($export->id);   // poll until status is "completed", then use download_url
```

### Audit log

| Method | Endpoint |
| --- | --- |
| `listAuditLog(array $params = [])` | `GET /audit-log` (`actor_type`, `actor_id`, `action`, `resource_type`, `resource_id`, `resource_name`, `start_date`, `end_date`, paging) |

```php
$entries = $marketing->listAuditLog(['action' => 'broadcast.scheduled', 'start_date' => '2026-10-01']);
```

### Settings

| Method | Endpoint |
| --- | --- |
| `getSettings()` | `GET /settings` |
| `updateSettings(array $params)` | `PATCH /settings` |

Sending a broadcast or enabling an automation needs a physical address in settings:

```php
$marketing->updateSettings(['business' => [
    'company_name'     => 'Example Health',
    'physical_address' => '1 Main St, San Francisco, CA 94105',
]]);
```

### Templates

| Method | Endpoint |
| --- | --- |
| `listTemplates(array $params = [])` | `GET /templates` (`folder_id`, paging) |
| `createTemplate(array $params)` | `POST /templates` (`name`, `html` required) |
| `getTemplate(string $template)` | `GET /templates/{id or alias}` |
| `updateTemplate(string $template, array $params)` | `PATCH /templates/{id or alias}` |
| `deleteTemplate(string $template)` | `DELETE /templates/{id or alias}` |
| `publishTemplate(string $template)` | `POST /templates/{template}/publish` |
| `duplicateTemplate(string $template)` | `POST /templates/{template}/duplicate` |
| `renderTemplate(string $template, array $params = [])` | `POST /templates/{template}/render` (`variables`, `version`) |
| `revertTemplate(string $template, array $params)` | `POST /templates/{template}/revert` (`version_id` required) |
| `listTemplateVersions(string $template, array $params = [])` | `GET /templates/{template}/versions` |
| `getTemplateVersion(string $template, string $versionId)` | `GET /templates/{template}/versions/{version_id}` |
| `listTemplateFolders(array $params = [])` | `GET /template-folders` |
| `createTemplateFolder(array $params)` | `POST /template-folders` (`name` required) |
| `getTemplateFolder(string $id)` | `GET /template-folders/{id}` |
| `updateTemplateFolder(string $id, array $params)` | `PATCH /template-folders/{id}` (`name` required) |
| `deleteTemplateFolder(string $id)` | `DELETE /template-folders/{id}` |

```php
$marketing->createTemplate(['name' => 'Welcome', 'alias' => 'welcome', 'html' => '<p>Hi {{name}}</p>']);
$marketing->publishTemplate('welcome');
$rendered = $marketing->renderTemplate('welcome', ['variables' => ['name' => 'Jane']]);
```

### Suppressions

| Method | Endpoint |
| --- | --- |
| `listSuppressions(array $params = [])` | `GET /suppressions` (`origin`, `reason`, paging) |
| `createSuppression(array $params)` | `POST /suppressions` (`email` required) |
| `getSuppression(string $suppression)` | `GET /suppressions/{id or email}` |
| `deleteSuppression(string $suppression)` | `DELETE /suppressions/{id or email}` |
| `addSuppressions(array $params)` | `POST /suppressions/batch/add` (`emails`, 1-100) |
| `removeSuppressions(array $params)` | `POST /suppressions/batch/remove` (exactly one of `emails` or `ids`, 1-100) |

```php
$marketing->addSuppressions(['emails' => ['a@example.com', 'b@example.com']]);
$marketing->removeSuppressions(['emails' => ['a@example.com']]);
```

### Marketing errors

Every non-2xx response throws `Paubox\Marketing\PauboxMarketingException`. Errors come back in one
of two formats:

- Marketing resources (contacts, segments, broadcasts and the rest) answer
  `{"statusCode": 403, "name": "invalid_api_key", "message": "API key is invalid"}`.
- Templates, template folders and suppressions answer authentication failures (a bad key or an
  inactive account) as
  `{"errors": [{"code": 401, "title": "Invalid Access Token", "details": "Access token is missing or does not match endpoint username"}]}`.
  Their other errors use the first format.

`getErrorName()` is `name`, or `errors[0].title` when there is no `name`; the message carries
`message`, or `errors[0].details`. The HTTP status (also `errors[0].code`) is on
`getStatusCode()`. Switch on the status and `getErrorName()` rather than the message, which is for
people and can change:

```php
use Paubox\Marketing\PauboxMarketingException;

try {
    $marketing->getContact('jane@example.com');
} catch (PauboxMarketingException $e) {
    $e->getStatusCode();   // 404
    $e->getErrorName();    // not_found
    $e->getMessage();      // getContact failed: HTTP 404 not_found: contact not found
    $e->getUrl();
    $e->getResponseBody(); // raw response
}
```

| Status | `name` |
| --- | --- |
| 401 | `missing_api_key`, or `Invalid Access Token` from templates, template folders and suppressions |
| 403 | `invalid_api_key`, `forbidden` |
| 404 | `not_found` |
| 409 | `conflict` |
| 422 | `validation_error` |
| 429 | `rate_limit_exceeded` |
| 500 | `internal_server_error` |
| 503 | `service_unavailable` |

The same exception is thrown, with no status, for an invalid argument caught before the request,
a missing API key, or a connection failure (the transport exception is on `getPrevious()`). Back
off and retry on 429 and 503.
