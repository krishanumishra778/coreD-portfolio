import { useEffect, useRef } from 'react'

export interface ConfirmRequest { title: string; body: string; confirm: string; cancel?: string; onConfirm: () => void }

/** Native modal dialog: focus is trapped and returned by the browser; Escape cancels. */
export function Confirm({ req, onClose }: { req: ConfirmRequest | null; onClose: () => void }) {
  const ref = useRef<HTMLDialogElement>(null)
  useEffect(() => {
    const d = ref.current
    if (!d) return
    if (req && !d.open) d.showModal()
    if (!req && d.open) d.close()
  }, [req])
  return (
    <dialog ref={ref} className="dialog" aria-labelledby="dlg-title" aria-describedby="dlg-body" onClose={onClose}
      onCancel={(e) => { e.preventDefault(); onClose() }}>
      {req && (
        <>
          <h2 id="dlg-title">{req.title}</h2>
          <p id="dlg-body">{req.body}</p>
          <div className="actions">
            <button type="button" className="btn btn-secondary" autoFocus onClick={onClose}>{req.cancel ?? 'Keep my answers'}</button>
            <button type="button" className="btn btn-danger" onClick={() => { req.onConfirm(); onClose() }}>{req.confirm}</button>
          </div>
        </>
      )}
    </dialog>
  )
}
