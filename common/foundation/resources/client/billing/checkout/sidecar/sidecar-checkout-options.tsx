import {apiClient} from '@common/http/query-client';
import {BackendResponse} from '@common/http/backend-response/backend-response';
import {showHttpErrorToast} from '@common/http/show-http-error-toast';
import {useMutation} from '@tanstack/react-query';
import {Button} from '@ui/buttons/button';
import {TextField} from '@ui/forms/input-field/text-field/text-field';
import {message} from '@ui/i18n/message';
import {Trans} from '@ui/i18n/trans';
import {toast} from '@ui/toast/toast';
import {useSettings} from '@ui/settings/use-settings';
import {Fragment, useMemo, useState} from 'react';

interface Props {
  productId: string;
  priceId: string;
}

interface Response extends BackendResponse {
  checkout_url?: string | null;
  message?: string | null;
  reference?: string;
  intent_id?: number;
}

type Provider = 'paystack' | 'momo' | 'deltapay';

export function SidecarCheckoutOptions({productId, priceId}: Props) {
  const {billing} = useSettings();
  const [phone, setPhone] = useState('');

  const providers = useMemo(
    () =>
      (
        [
          ['paystack', billing?.sidecar?.providers?.paystack],
          ['momo', billing?.sidecar?.providers?.momo],
          ['deltapay', billing?.sidecar?.providers?.deltapay],
        ] as const
      ).filter(([, config]) => config?.enable),
    [billing?.sidecar?.providers],
  );

  const checkoutMutation = useMutation({
    mutationFn: (provider: Provider) =>
      apiClient
        .post<Response>('billing/sidecar/create-intent', {
          product_id: productId,
          price_id: priceId,
          provider,
          phone: provider === 'momo' ? phone : undefined,
        })
        .then(r => r.data),
    onSuccess: response => {
      if (response.checkout_url) {
        window.location.href = response.checkout_url;
        return;
      }
      toast(response.message || message('Payment request sent.'));
    },
    onError: err => showHttpErrorToast(err),
  });

  if (!providers.length) {
    return null;
  }

  return (
    <div className="space-y-4">
      {providers.map(([provider, config]) => (
        <Fragment key={provider}>
          {provider === 'momo' ? (
            <div className="rounded-card border p-4">
              <div className="mb-3 text-sm font-medium">
                {config?.label || 'MTN MoMo'}
              </div>
              <TextField
                type="tel"
                label={<Trans message="Phone number" />}
                value={phone}
                onChange={e => setPhone(e.target.value)}
                placeholder="+2782..."
                className="mb-3"
              />
              <Button
                variant="outline"
                className="w-full"
                disabled={checkoutMutation.isPending || !phone.trim()}
                onClick={() => checkoutMutation.mutate('momo')}
              >
                <Trans message="Send payment request" />
              </Button>
            </div>
          ) : (
            <Button
              variant="outline"
              className="w-full"
              disabled={checkoutMutation.isPending}
              onClick={() =>
                checkoutMutation.mutate(provider as Exclude<Provider, 'momo'>)
              }
            >
              <Trans
                message="Continue with :provider"
                values={{provider: config?.label || provider}}
              />
            </Button>
          )}
        </Fragment>
      ))}
    </div>
  );
}
