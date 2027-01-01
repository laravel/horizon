<script type="text/ecmascript-6">
    import Chart from 'chart.js';

    Chart.defaults.global.defaultFontFamily = getComputedStyle(document.body).fontFamily;

    export default {
        props: ['data'],

        data(){
            return {
                context: null,
                chart:null
            }
        },

        mounted(){
            this.context = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(this.context, {
                type: 'line',
                options: {
                    maintainAspectRatio: false,
                    tooltips: {
                        intersect: false,
                    },
                    legend: {
                        display: false,
                    },
                    scales: {
                        yAxes: [
                            {
                                ticks: {
                                    beginAtZero: true,
                                    fontColor: '#8b8d98',
                                    maxTicksLimit: 6,
                                    callback: (value, index, values) => {
                                        return this.data.datasets[0].label === "Seconds"
                                            ? `${value} secs`
                                            : value;
                                    },
                                },
                                gridLines: {
                                    color: 'rgba(139, 141, 152, 0.2)',
                                    drawBorder: false,
                                    zeroLineColor: 'rgba(139, 141, 152, 0.2)',
                                },
                                beforeBuildTicks: function (scale) {
                                    var max = scale.chart.data.datasets[0].data.reduce((max, value) => value > max ? value : max)

                                    scale.max = parseFloat(max) + parseFloat(max * 0.25);
                                },
                            }
                        ],
                        xAxes: [
                            {
                                ticks: {
                                    autoSkipPadding: 64,
                                    fontColor: '#8b8d98',
                                    maxRotation: 0,
                                    callback: (label, index, labels) => {
                                        const [day, time] = label.split(', ');

                                        return labels.every(other => other.startsWith(`${day},`)) ? time : label;
                                    },
                                },
                                gridLines: {
                                    display: false
                                },
                            },
                        ]
                    }
                },
                data: this.data
            });
        },
    }
</script>

<template>
    <div style="position: relative; height: 18rem;">
        <canvas ref="canvas"></canvas>
    </div>
</template>
