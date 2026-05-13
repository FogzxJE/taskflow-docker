# Simple nginx to serve static HTML/CSS/JS
FROM nginx:1.25-alpine

COPY index.html      /usr/share/nginx/html/index.html
COPY css/            /usr/share/nginx/html/css/
COPY js/             /usr/share/nginx/html/js/
COPY nginx.conf      /etc/nginx/conf.d/default.conf

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
  CMD wget -qO- http://localhost:80 || exit 1

EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
