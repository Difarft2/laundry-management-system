const escapeHtml = (value: string): string =>
  value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')

/**
 * Mencetak blob invoice PNG tanpa ikut mencetak toolbar/dialog preview.
 * Gambar diskalakan proporsional agar seluruh informasi tetap masuk halaman.
 */
export const printInvoiceBlob = async (blob: Blob, kodePesanan: string): Promise<void> => {
  const imageUrl = URL.createObjectURL(blob)
  const iframe = document.createElement('iframe')

  iframe.setAttribute('aria-hidden', 'true')
  iframe.style.position = 'fixed'
  iframe.style.top = '0'
  iframe.style.left = '-10000px'
  iframe.style.width = '800px'
  iframe.style.height = '1200px'
  iframe.style.border = '0'

  let cleanedUp = false
  const cleanup = () => {
    if (cleanedUp) return
    cleanedUp = true
    iframe.remove()
    URL.revokeObjectURL(imageUrl)
  }

  const title = `Invoice ${escapeHtml(kodePesanan)}`
  const html = `<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>${title}</title>
  <style>
    @page { size: A4 portrait; margin: 8mm; }
    * { box-sizing: border-box; }
    html, body {
      width: 100%;
      height: 100%;
      margin: 0;
      padding: 0;
      background: #ffffff;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    body {
      display: flex;
      align-items: center;
      justify-content: center;
    }
    img {
      display: block;
      width: auto;
      height: auto;
      max-width: 100%;
      max-height: 275mm;
      object-fit: contain;
    }
  </style>
</head>
<body>
  <img src="${imageUrl}" alt="${title}">
</body>
</html>`

  document.body.appendChild(iframe)

  const doc = iframe.contentDocument
  const win = iframe.contentWindow

  if (!doc || !win) {
    cleanup()
    throw new Error('Browser tidak mendukung pencetakan invoice.')
  }

  try {
    doc.open()
    doc.write(html)
    doc.close()
  } catch (error) {
    cleanup()
    throw error
  }

  try {
    await new Promise<void>((resolve, reject) => {
      const image = doc.querySelector('img')
      const timeout = window.setTimeout(() => {
        reject(new Error('Gambar invoice tidak selesai dimuat.'))
      }, 15_000)

      const finish = () => {
        window.clearTimeout(timeout)
        resolve()
      }

      const fail = () => {
        window.clearTimeout(timeout)
        reject(new Error('Gambar invoice gagal dimuat.'))
      }

      const triggerPrint = () => {
        try {
          win.focus()
          win.print()
          finish()
        } catch (error) {
          window.clearTimeout(timeout)
          reject(error)
        }
      }

      if (!image) {
        fail()
        return
      }

      image.addEventListener('error', fail, { once: true })

      if (image.complete) {
        if (image.naturalWidth === 0) {
          fail()
          return
        }

        window.setTimeout(triggerPrint, 100)
      } else {
        image.addEventListener('load', () => window.setTimeout(triggerPrint, 100), { once: true })
      }

      win.addEventListener('afterprint', cleanup, { once: true })
    })
  } catch (error) {
    cleanup()
    throw error
  }

  // Sebagian browser tidak memicu afterprint saat dialog cetak ditutup.
  window.setTimeout(cleanup, 60_000)
}
