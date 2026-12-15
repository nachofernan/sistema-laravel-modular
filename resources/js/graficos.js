/**
 * Componente Alpine `grafico`: dibuja un gráfico de Chart.js a partir de una
 * especificación chica que arma el servidor (ver <x-gestionriesgos.grafico>).
 *
 * Chart.js se importa de forma dinámica: Vite lo separa en su propio chunk y
 * sólo se descarga en las pantallas que tienen gráficos.
 *
 * Especificación:
 *   tipo        'doughnut' | 'bar' | 'line'
 *   etiquetas   [string]                    categorías del eje / porciones
 *   series      [{ nombre, datos: [num], color?, colores?, grupo? }]
 *               grupo: con apilado, las series del mismo grupo forman una barra propia por
 *               categoría (stack de Chart.js); la leyenda no repite nombres (D-089)
 *   apilado     bool     barras apiladas
 *   horizontal  bool     barras horizontales
 *   sufijo      string   se agrega al valor en el tooltip y el eje ('%')
 *   alClic      { propiedad, valores: [..] } | null
 *               al hacer clic en la categoría i, hace $wire.set(propiedad, valores[i])
 *
 * Livewire: el contenedor lleva wire:key con el hash de la especificación, así que
 * cuando cambian los datos el elemento se reemplaza y el gráfico se rearma desde cero.
 */

let cargaChart = null

function cargarChart() {
    cargaChart ??= import('chart.js').then(({ Chart, registerables }) => {
        Chart.register(...registerables)
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily
        Chart.defaults.font.size = 11
        Chart.defaults.color = '#6b7280' // gray-500
        Chart.defaults.borderColor = '#f3f4f6' // gray-100
        return Chart
    })

    return cargaChart
}

const formato = new Intl.NumberFormat('es-AR', { maximumFractionDigits: 1 })

function configuracion(spec, componente) {
    const sufijo = spec.sufijo ?? ''
    const esTorta = spec.tipo === 'doughnut'

    const datasets = spec.series.map((serie) => ({
        label: serie.nombre,
        data: serie.datos,
        backgroundColor: serie.colores ?? serie.color,
        borderColor: esTorta ? '#ffffff' : (serie.color ?? undefined),
        borderWidth: esTorta ? 2 : (spec.tipo === 'line' ? 2 : 0),
        borderRadius: spec.tipo === 'bar' ? 4 : 0,
        maxBarThickness: 40,
        tension: 0.3,
        fill: false,
        pointRadius: 3,
        stack: serie.grupo,
        grupo: serie.grupo,
    }))
    const hayGrupos = datasets.some((d) => d.grupo)

    // En la torta suma el porcentaje sobre el total; en barras/líneas, el valor con su sufijo.
    const tooltipEtiqueta = (ctx) => {
        if (esTorta) {
            const total = ctx.dataset.data.reduce((a, b) => a + b, 0)
            const porcentaje = total ? formato.format((ctx.parsed * 100) / total) : 0
            return `${ctx.label}: ${formato.format(ctx.parsed)} (${porcentaje}%)`
        }
        const valor = spec.horizontal ? ctx.parsed.x : ctx.parsed.y
        const nombre = [ctx.dataset.label, ctx.dataset.grupo].filter(Boolean).join(' · ')
        return `${nombre ? nombre + ': ' : ''}${formato.format(valor)}${sufijo}`
    }

    const eje = (apilado) => ({
        stacked: apilado,
        grid: { display: true },
        ticks: { precision: 0, callback: (v) => formato.format(v) + sufijo },
        beginAtZero: true,
    })

    const opciones = {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 400 },
        plugins: {
            legend: {
                display: esTorta || spec.series.length > 1,
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    boxWidth: 8,
                    padding: 14,
                    // Con grupos, cada nombre aparece una vez: el de la última serie que lo usa.
                    filter: (item, data) => !hayGrupos
                        || data.datasets.findLastIndex((d) => d.label === item.text) === item.datasetIndex,
                },
            },
            tooltip: { callbacks: { label: tooltipEtiqueta } },
        },
    }

    // Con grupos, un clic en la leyenda oculta o muestra ese nombre en todos los grupos.
    if (hayGrupos) {
        opciones.plugins.legend.onClick = (_evento, item, leyenda) => {
            const chart = leyenda.chart
            const visible = chart.isDatasetVisible(item.datasetIndex)
            chart.data.datasets.forEach((d, i) => {
                if (d.label === item.text) chart.setDatasetVisibility(i, !visible)
            })
            chart.update()
        }
    }

    if (esTorta) {
        opciones.cutout = '65%'
    } else {
        opciones.indexAxis = spec.horizontal ? 'y' : 'x'
        const categorias = { stacked: !!spec.apilado, grid: { display: false } }
        opciones.scales = spec.horizontal
            ? { x: eje(!!spec.apilado), y: categorias }
            : { x: categorias, y: eje(!!spec.apilado) }
    }

    if (spec.alClic) {
        opciones.onClick = (_evento, elementos) => {
            if (!elementos.length) return
            const valor = spec.alClic.valores[elementos[0].index]
            if (valor !== null && valor !== undefined) {
                componente.$wire.set(spec.alClic.propiedad, String(valor))
            }
        }
        opciones.onHover = (evento, elementos) => {
            evento.native.target.style.cursor = elementos.length ? 'pointer' : 'default'
        }
    }

    return { type: spec.tipo, data: { labels: spec.etiquetas, datasets }, options: opciones }
}

export function grafico(spec) {
    return {
        grafico: null,

        async init() {
            const Chart = await cargarChart()
            // El componente puede haberse destruido mientras se descargaba Chart.js.
            if (!this.$refs.lienzo?.isConnected) return
            this.grafico = new Chart(this.$refs.lienzo, configuracion(spec, this))
        },

        destroy() {
            this.grafico?.destroy()
            this.grafico = null
        },
    }
}
