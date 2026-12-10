# One image per API lab. Build context is apilabs/:
#   docker build --build-arg LAB=chatgram -t krazeplanet/apilab-chatgram apilabs
# (deploy/docker-compose.yml builds every lab this way.)
FROM node:22-alpine

WORKDIR /app
ENV NODE_ENV=production PORT=3000

COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund && npm cache clean --force

COPY _shared ./_shared
ARG LAB
RUN test -n "$LAB" || (echo "build with --build-arg LAB=<folder>" && exit 1)
COPY ${LAB} ./lab
# Labs that accept uploads write them to lab/uploads (a tmpfs in compose).
RUN mkdir -p ./lab/uploads && chown node:node ./lab/uploads

USER node
EXPOSE 3000
CMD ["node", "lab/server.js"]
