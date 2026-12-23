import {
  InsightsReportCharts,
  InsightsReportChartsProps,
} from '@app/admin/reports/insights-report-charts';
import {FanGrowthPanel} from '@app/web-player/backstage/insights/fan-growth-panel';
import {appQueries} from '@app/app-queries';
import {SmallArtistImage} from '@app/web-player/artists/artist-image/small-artist-image';
import {ArtistLink} from '@app/web-player/artists/artist-link';
import {BackstageInsightsLayout} from '@app/web-player/backstage/insights/backstage-insights-layout';
import {BackstageInsightsTitle} from '@app/web-player/backstage/insights/backstage-insights-title';
import {useRequiredParams} from '@common/ui/navigation/use-required-params';
import {useQuery} from '@tanstack/react-query';

interface Props {
  isNested?: boolean;
}
export function BackstageArtistInsights({isNested}: Props) {
  const {artistId} = useRequiredParams(['artistId']);
  const {data} = useQuery(appQueries.artists.show(artistId).artist('artist'));
  return (
    <BackstageInsightsLayout
      isNested={isNested}
      reportModel={`artist=${artistId}`}
      title={
        data?.artist && (
          <BackstageInsightsTitle
            image={<SmallArtistImage artist={data.artist} />}
            name={<ArtistLink artist={data.artist} />}
          />
        )
      }
    >
      <ArtistInsightsCharts artistId={artistId} showTracks />
    </BackstageInsightsLayout>
  );
}

export function NestedBackstageArtistInsights() {
  return <BackstageArtistInsights isNested />;
}

// TUNES-27: fan growth from the artist's referral link sits above the charts.
// The layout passes the date range and model through to this element.
function ArtistInsightsCharts({
  artistId,
  ...props
}: InsightsReportChartsProps & {artistId: string}) {
  return (
    <>
      <FanGrowthPanel artistId={artistId} />
      <InsightsReportCharts {...props} />
    </>
  );
}
