FROM node:24-bookworm-slim

ARG PNPM_VERSION=10.34.10

RUN npm install -g pnpm@${PNPM_VERSION}

WORKDIR /var/www/html

EXPOSE 3000

CMD ["pnpm", "dev", "--host", "0.0.0.0"]