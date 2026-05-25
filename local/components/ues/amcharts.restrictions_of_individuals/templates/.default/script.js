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
    am4core.ready(function () {

        // Themes begin
        am4core.useTheme(am4themes_animated);
        // Themes end

        chart = am4core.create("chartdiv", am4charts.XYChart);

        chart.data = JSON.parse(chartData);

        chart.padding(40, 40, 40, 40);

        let categoryAxis = chart.xAxes.push(new am4charts.CategoryAxis());
        categoryAxis.renderer.grid.template.location = 0;
        categoryAxis.dataFields.category = "district";
        categoryAxis.renderer.minGridDistance = 60;
        categoryAxis.renderer.inversed = true;
        categoryAxis.renderer.grid.template.disabled = true;
        categoryAxis.renderer.labels.template.rotation = 300;
        categoryAxis.renderer.labels.template.horizontalCenter = "right";

        let valueAxis = chart.yAxes.push(new am4charts.ValueAxis());
        valueAxis.min = 0;
        valueAxis.extraMax = 0.1;

        let series = chart.series.push(new am4charts.ColumnSeries());
        series.dataFields.categoryX = "district";
        series.dataFields.valueY = "deals";
        series.tooltipText = "{valueY.value}"
        series.columns.template.strokeOpacity = 0;
        series.columns.template.column.cornerRadiusTopRight = 10;
        series.columns.template.column.cornerRadiusTopLeft = 10;
        let labelBullet = series.bullets.push(new am4charts.LabelBullet());
        labelBullet.label.verticalCenter = "bottom";
        labelBullet.label.dy = -10;
        labelBullet.label.text = "{values.valueY.workingValue.formatNumber('#.')}";

        chart.zoomOutButton.disabled = true;

        // as by default columns of the same series are of the same color, we add adapter which takes colors from chart.colors color set
        series.columns.template.adapter.add("fill", function (fill, target) {
            return chart.colors.getIndex(target.dataItem.index);
        });

        categoryAxis.sortBySeries = series;

    }); // end am4core.ready()
}