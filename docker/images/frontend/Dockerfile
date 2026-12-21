FROM node:24-alpine AS frontend-build

WORKDIR /opt/project

# Копирование package-файлов и установка зависимостей (слой кэшируется)
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci

# Копирование исходного кода и сборка
COPY frontend/ ./
RUN npm run build

############################################################################
# prod: статическая сборка Vue за nginx на порту 3000 (gateway проксирует на webapp:3000)
FROM nginx:1.27-alpine AS frontend-prod

COPY docker/images/frontend/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=frontend-build /opt/project/dist /usr/share/nginx/html

EXPOSE 3000
