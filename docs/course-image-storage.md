# Course image storage

Course uploads are stored outside the public web roots. The `course.image` column contains a stable value such as `course-media:abc123.jpg`; the frontend and backend serve it through `/course/image?key=abc123.jpg`.

## Production setup

Copy `.env.example` to `.env` (or configure the same native environment variables on the server), then set a persistent directory that survives releases and container replacement:

```dotenv
COURSE_IMAGE_STORAGE_PATH=/var/lib/english-with-hai/course-images
COURSE_IMAGE_PUBLIC_BASE_URL=https://your-learner-domain.example
```

`COURSE_IMAGE_PUBLIC_BASE_URL` is optional. Set it to the frontend origin when the admin and learner sites use different domains. The PHP process must have read/write access to `COURSE_IMAGE_STORAGE_PATH`, and that path must be a persistent volume rather than a release directory.

Run migrations after deploying:

```bash
php yii migrate
```

The migration copies legacy files from `backend/web/uploads/courses` and rewrites their database values. It does not delete the old files.

Local and production storage are separate. If local course data is promoted to production, copy `storage/course-images/` to the production persistent directory together with the database; a `localhost` URL is never stored for new uploads.

Back up the course image directory together with the database.
