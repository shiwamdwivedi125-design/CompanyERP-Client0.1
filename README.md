# CompanyERP-Client0.1

## Deploy on Render

This is a PHP application. Render must build it with the Docker runtime; a Node.js runtime cannot run PHP.

1. In Render, create or update a **Web Service** for this repository and select **Docker** as its runtime.
2. Set the Dockerfile path to `./Dockerfile` and leave the Docker command empty.
3. Keep the repository root directory blank, then deploy the latest `main` commit.
4. Use the root `render.yaml` Blueprint to configure the health check, demo environment, generated `APP_KEY`, and persistent storage.

Do not use `yarn`, `npm start`, or a Node.js runtime as the service start command. The root `package.json` intentionally prints a clear error if the service is still configured as Node.

The Blueprint includes a persistent disk for SQLite, which requires a Render plan that supports disks. For production, configure Oracle (or a client-approved production database), SMTP, HTTPS domain settings, and real administrator accounts before setting `APP_ENV=production` and `DEMO_MODE=false`. The default Blueprint configuration is for a demonstration deployment, not production financial data.