type Steps<T> = {
  save: () => Promise<T>;
  onSaved: (result: T) => void;
  refresh: () => Promise<void>;
  onRefreshFailed: () => void;
};

export async function saveThenRefresh<T>({ save, onSaved, refresh, onRefreshFailed }: Steps<T>) {
  onSaved(await save());
  await refresh().catch(onRefreshFailed);
}
