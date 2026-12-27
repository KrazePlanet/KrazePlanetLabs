# One image per API lab. Build context is apilabs/:
#   docker build --build-arg LAB=chatgram -t krazeplanet/apilab-chatgram apilabs
# (deploy/docker-compose.yml builds every lab this way.)

# Stage 1: install the packages. npm, yarn and the headers stay behind here.
FROM node:22-alpine AS deps
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund

# Stage 2: only Node itself, the packages and one lab.
FROM alpine:3.22
RUN apk add --no-cache libstdc++ \
 && addgroup -g 1000 node && adduser -u 1000 -G node -s /bin/sh -D node
COPY --from=deps /usr/local/bin/node /usr/local/bin/node

WORKDIR /app
ENV NODE_ENV=production PORT=3000
COPY --from=deps /app ./
COPY _shared ./_shared

# Everything above is the same for all labs, so Docker stores and builds it once.
ARG LAB
RUN test -n "$LAB" || (echo "build with --build-arg LAB=<folder>" && exit 1)
COPY ${LAB} ./lab
# Labs that accept uploads write them to lab/uploads (a tmpfs in compose).
RUN mkdir -p ./lab/uploads && chown node:node ./lab/uploads

USER node
EXPOSE 3000
CMD ["node", "lab/server.js"]
