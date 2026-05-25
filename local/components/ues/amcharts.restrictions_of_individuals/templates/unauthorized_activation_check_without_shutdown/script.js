BX.addCustomEvent('BX.Main.Filter:apply', function (command, params) {
    if (!command) return;

    let workarea = $('#' + command);

    $.post(window.location.href).done(function (data) {
        let response = $('<div>').html(data);
        let newContent = response.find('#' + command);

        if (newContent.length) {
            workarea.html(newContent.html());
        }
    }).fail(function () {
        console.error('Ошибка загрузки данных');
    });
});
function createChart(chartData) {
    am4core.ready(function() {

        // Themes begin
        am4core.useTheme(am4themes_animated);
        // Themes end

        // create chart
        let chart = am4core.create("chartdiv", am4plugins_sunburst.Sunburst);
        chart.padding(0,0,0,0);
        chart.radius = am4core.percent(98);

        chart.data = [JSON.parse(chartData)];

        chart.colors.step = 2;
        chart.fontSize = 11;
        chart.innerRadius = am4core.percent(10);

        // define data fields
        chart.dataFields.value = "value";
        chart.dataFields.name = "name";
        chart.dataFields.children = "children";

        let level0SeriesTemplate = new am4plugins_sunburst.SunburstSeries();
        level0SeriesTemplate.hiddenInLegend = true;
        chart.seriesTemplates.setKey("0", level0SeriesTemplate);

        // this makes labels to be hidden if they don't fit
        level0SeriesTemplate.labels.template.truncate = false;
        level0SeriesTemplate.labels.template.hideOversized = false;
        level0SeriesTemplate.labels.template.fill = am4core.color("#323330");
        level0SeriesTemplate.labels.template.wrap = true;
        level0SeriesTemplate.labels.template.text = '{name}: {value}';

        level0SeriesTemplate.labels.template.adapter.add("rotation", function(rotation, target) {
            target.maxWidth = target.dataItem.slice.radius - target.dataItem.slice.innerRadius - 10;
            target.maxHeight = Math.abs(target.dataItem.slice.arc * (target.dataItem.slice.innerRadius + target.dataItem.slice.radius) / 2 * am4core.math.RADIANS);
            rotation = 0;

            return rotation;
        });

        let level1SeriesTemplate = level0SeriesTemplate.clone();
        chart.seriesTemplates.setKey("1", level1SeriesTemplate);
        level1SeriesTemplate.fillOpacity = 0.75;
        level1SeriesTemplate.hiddenInLegend = true;

        let level2SeriesTemplate = level0SeriesTemplate.clone();
        chart.seriesTemplates.setKey("2", level2SeriesTemplate);
        level2SeriesTemplate.fillOpacity = 0.5;
        level2SeriesTemplate.hiddenInLegend = true;

        chart.legend = new am4charts.Legend();

    }); // end am4core.ready()
}