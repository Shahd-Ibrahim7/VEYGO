# VEYGO workflows
**Reservation:** reserved -> approved (manager/admin) -> picked up (staff, car becomes rented) -> returned (car becomes active, or out of service if damaged).
A reservation can be cancelled while reserved or approved, and rejected while reserved. Paid money is then marked refunded; nothing is deleted.

**Payments:** staff (manager/admin) record paid or pending payments. The total of paid + pending can never exceed the reservation total.
Paid and refunded payments are history: only method and date can be corrected. Only pending payments can be deleted.

**Car status:** active <-> out of service (staff, with a "ready for service" confirmation). "rented" is set only by a pick-up and cleared only by a return.
A returned car moves to the office where it was actually returned.

**Roles:** admin = everything. manager = everything except employees and offices. agent = view and hand over/receive cars, no approvals, no payments, no reports. customer = own profile and reservations only.
