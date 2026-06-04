FROM python:3.11-slim

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends git && rm -rf /var/lib/apt/lists/*

COPY requirements.txt .
RUN pip install --no-cache-dir --trusted-host pypi.org --trusted-host files.pythonhosted.org -r requirements.txt

# Устанавливаем watchdog для автообновления
RUN pip install --no-cache-dir watchdog

COPY . .

EXPOSE 8000

# Указываем использовать специальный конфиг для Docker
CMD ["sh", "-c", "chmod +x ./build.sh && ./build.sh && mkdocs serve --config-file mkdocs.docker.yml --dev-addr=0.0.0.0:8000"]