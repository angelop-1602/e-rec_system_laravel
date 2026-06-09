# REC Routes

## Public

- `GET /submit`: protocol submission form.
- `POST /submit`: store pending submission and send verification email.
- `GET /submit/{protocol}/pending`: pending verification confirmation page.
- `GET /submit/{protocol}/verify`: signed email verification link.
- `GET /track`: tracking login form.
- `POST /track`: validate tracking code and PIN.
- `GET /track/{trackingCode}`: tracking workspace after PIN validation.
- `POST /track/{trackingCode}/protocols/{protocol}/corrections`: upload requested corrections.
- `POST /track/{trackingCode}/logout`: clear tracking access session.

## Chair

- `GET /chair/rec`: verified active protocol queue.
- `GET /chair/rec/{protocol}`: chair protocol workbench.
- `POST /chair/rec/{protocol}/screening`: completeness screening action.
- `POST /chair/rec/{protocol}/routing`: set review route and assignments.
- `POST /chair/rec/{protocol}/decisions`: record decision.
- `PATCH /chair/rec/{protocol}/archive`: archive protocol.

## Reviewer

- `GET /reviewer/rec`: assignment inbox.
- `GET /reviewer/rec/assignments/{assignment}`: review workbench.
- `POST /reviewer/rec/assignments/{assignment}/reviews`: save or submit review payload.

Staff routes require Laravel authentication and matching roles.
