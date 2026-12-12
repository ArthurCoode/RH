# Imagens da marca e de compartilhamento

Fontes em HTML, renderizadas com o Chrome em modo headless. Rode a partir de `app/`
(ajuste o caminho do Chrome se necessário):

```bash
CHROME="/c/Program Files/Google/Chrome/Application/chrome.exe"
SRC="file:///$(pwd -W)/resources/og"

# Imagem de compartilhamento (Open Graph / WhatsApp / redes): 1200x630
"$CHROME" --headless=new --hide-scrollbars --virtual-time-budget=8000 \
  --window-size=1200,630 --screenshot="$(pwd -W)/public/og/diagnostico-5x2.png" "$SRC/diagnostico-5x2.html"
```

Ícones (`favicon.ico`, `apple-touch-icon.png`, `icon-512.png`): `node resources/og/icons.mjs`.
O script desenha a mesma geometria do SVG de `icon.html`, que também é o `public/favicon.svg`.
O Chrome headless não serve para os ícones: ele não abre janelas menores que ~500px.

Os números do card na imagem de compartilhamento são o resultado padrão do Diagnóstico 5x2;
se o padrão mudar, atualize a imagem.
