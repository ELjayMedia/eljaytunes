import {Button} from '@ui/buttons/button';
import {Trans} from '@ui/i18n/trans';
import {useSettings} from '@ui/settings/use-settings';
import {Link} from 'react-router';
import {useSuspenseQuery} from '@tanstack/react-query';
import {StripeElementsForm} from '../../checkout/stripe/stripe-elements-form';
import {billingQueries} from '@common/billing/billing-queries';

const previousUrl = '/billing';

type SidecarProviderConfig = {
  enable?: boolean;
  label?: string;
};

export function Component() {
  const query = useSuspenseQuery(billingQueries.user());
  const {base_url, billing} = useSettings();
  const gatewayName = query.data.subscription.gateway_name;

  if (['paystack', 'momo', 'deltapay'].includes(gatewayName)) {
    const providers = (
      [
        ['paystack', billing?.sidecar?.providers?.paystack],
        ['momo', billing?.sidecar?.providers?.momo],
        ['deltapay', billing?.sidecar?.providers?.deltapay],
      ] as const
    ).filter(
      (
        entry,
      ): entry is ['paystack' | 'momo' | 'deltapay', SidecarProviderConfig] =>
        !!entry[1]?.enable,
    );

    return (
      <div className="max-w-[464px] space-y-16">
        <div className="rounded-md border p-20">
          <div className="text-lg font-semibold">
            <Trans message="Current payment method" />
          </div>
          <div className="mt-8 text-muted">
            <Trans
              message="This subscription is managed through :provider. Sidecar payment methods are configured on the payments service, not updated through the card form below."
              values={{provider: providerLabel(gatewayName)}}
            />
          </div>
        </div>
        <div className="rounded-md border p-20">
          <div className="text-lg font-semibold">
            <Trans message="Available Sidecar methods" />
          </div>
          {providers.length ? (
            <div className="mt-12 space-y-8">
              {providers.map(([provider, config]) => (
                <div
                  key={provider}
                  className="flex items-center justify-between rounded-md border px-12 py-10"
                >
                  <span>{config.label || providerLabel(provider)}</span>
                  {provider === gatewayName ? (
                    <span className="text-sm text-muted">
                      <Trans message="Current" />
                    </span>
                  ) : null}
                </div>
              ))}
            </div>
          ) : (
            <div className="mt-12 text-muted">
              <Trans message="No Sidecar payment methods are currently configured on this server." />
            </div>
          )}
          <div className="mt-12 text-sm text-muted">
            <Trans message="To switch Sidecar providers, cancel the current subscription and subscribe again with the payment method you want to use." />
          </div>
        </div>
        <Button
          variant="outline"
          className="w-full"
          size="md"
          to={previousUrl}
          elementType={Link}
          type="button"
        >
          <Trans message="Go back" />
        </Button>
      </div>
    );
  }

  if (gatewayName === 'paypal') {
    return (
      <div className="max-w-[464px] space-y-16">
        <div className="rounded-md border p-20 text-muted">
          <Trans message="PayPal subscriptions are managed in PayPal. Use the billing page link to update your PayPal funding source." />
        </div>
        <Button
          variant="outline"
          className="w-full"
          size="md"
          to={previousUrl}
          elementType={Link}
          type="button"
        >
          <Trans message="Go back" />
        </Button>
      </div>
    );
  }

  return (
    <div className="max-w-[464px]">
      <StripeElementsForm
        confirmType="confirmSetup"
        createType="setupIntent"
        submitLabel={<Trans message="Change" />}
        returnUrl={`${base_url}/billing/change-payment-method/done`}
      />
      <Button
        variant="outline"
        className="mt-16 w-full"
        size="md"
        to={previousUrl}
        elementType={Link}
        type="button"
      >
        <Trans message="Go back" />
      </Button>
    </div>
  );
}

function providerLabel(provider: string) {
  switch (provider) {
    case 'paystack':
      return 'Paystack';
    case 'momo':
      return 'MTN MoMo';
    case 'deltapay':
      return 'DeltaPay';
    default:
      return provider;
  }
}
