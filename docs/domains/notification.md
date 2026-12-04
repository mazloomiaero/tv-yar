# Domain: Notification

## Owns

`notifications` table (columns not specified in source), operational `sms_messages` audit table, `NotificationService`, jobs.

## Jobs

`SendSmsJob` (dispatched sync so SMS is not blocked by an idle queue worker), `SendEmailJob`, `SendServiceNotificationJob`.

## Notification classes

`ServiceRequestCreatedNotification`, `TechnicianAssignedNotification`, `ServiceStatusChangedNotification`, `PaymentConfirmedNotification`, `FeedbackRequestNotification`, `DeviceReadyNotification`.

## Rule

Notifications are fed by **domain events**. This domain must not reimplement Service Request or Payment logic.

## Event mapping (named classes only)

`SendNamedNotifications` runs synchronously and passes **entity id only**. `NotificationService` records `notifications.name` and dispatches channel jobs. Operational SMS for `ServiceRequestCreated` is handled by `ServiceRequestCreatedSmsSender` (FarazSMS patterns) and logged to `sms_messages`.

| Domain event | Notification class |
|---|---|
| `ServiceRequestCreated` | `ServiceRequestCreatedNotification` |
| `ServiceRequestAssigned` | `TechnicianAssignedNotification` |
| `ServiceStatusChanged` | `ServiceStatusChangedNotification` |
| `PaymentConfirmed` | `PaymentConfirmedNotification`, `FeedbackRequestNotification` |
| `DeviceDelivered` | `DeviceReadyNotification` |

`FeedbackRequestNotification` uses existing `PaymentConfirmed` (core process: Payment → Feedback). `DeviceReadyNotification` uses existing `DeviceDelivered`. No extra events.

## Gaps

Full channel matrix beyond request-created customer/manager patterns is still unspecified. `notifications` remains name-only; delivery detail lives in `sms_messages`.
