"use client";

import { useMutation } from "@tanstack/react-query";
import { Sparkles } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { ROUTES } from "@/lib/constants";
import { createId } from "@/lib/id";
import { isOrderActive } from "@/lib/order-tracking";
import { getAssistantReply } from "@/services/assistant";
import { useOrders } from "@/hooks/useOrders";
import type { AssistantReply } from "@/types/catalog";
import { AssistantComposer } from "./AssistantComposer";
import { AssistantMessage, type ChatMessage, TypingIndicator } from "./AssistantMessage";
import { AssistantSuggestions } from "./AssistantSuggestions";

const FAILED_REPLY = "Sorry, I could not answer that just now. Please try again.";

export function AssistantScreen() {
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const { orders } = useOrders();
  const latestOrderId = orders.find(isOrderActive)?.id ?? orders[0]?.id;
  const endRef = useRef<HTMLDivElement>(null);

  const reply = useMutation({ mutationFn: getAssistantReply });

  useEffect(() => {
    endRef.current?.scrollIntoView({ behavior: "smooth", block: "end" });
  }, [messages.length, reply.isPending]);

  function toAssistantMessage({ intent, text, products }: AssistantReply): ChatMessage {
    const id = createId();
    if (intent !== "track") {
      return { id, role: "assistant", text, products };
    }
    return latestOrderId
      ? { id, role: "assistant", text, products, action: { label: "Track latest order", href: ROUTES.track(latestOrderId) } }
      : {
          id,
          role: "assistant",
          text: "Sign in and open My Orders to check orders linked to your Clothing Store account.",
          products,
          action: { label: "My Orders", href: ROUTES.orders },
        };
  }

  function handleSend(text: string) {
    setMessages((current) => [...current, { id: createId(), role: "user", text, products: [] }]);
    reply.mutate(text, {
      onSuccess: (data) => setMessages((current) => [...current, toAssistantMessage(data)]),
      onError: () =>
        setMessages((current) => [
          ...current,
          { id: createId(), role: "assistant", text: FAILED_REPLY, products: [] },
        ]),
    });
  }

  return (
    <main className="min-h-dvh bg-surface pb-110">
      <DetailHeader title="RK Assistant" hasCartLink={false} />
      {messages.length === 0 ? (
        <section aria-labelledby="assistant-greeting" className="flex flex-col items-center px-14 pt-28">
          <span className="flex size-52 animate-pop items-center justify-center rounded-full bg-primary text-accent motion-reduce:animate-none">
            <Sparkles strokeWidth={1.75} aria-hidden="true" className="size-24" />
          </span>
          <h2 id="assistant-greeting" className="mt-14 text-title font-medium">
            How can I help you today?
          </h2>
          <p className="mt-4 mb-22 text-label text-ink-muted">Pick a question or type your own below.</p>
          <AssistantSuggestions isDisabled={reply.isPending} onPick={handleSend} />
        </section>
      ) : (
        <ol aria-live="polite" className="flex flex-col gap-14 px-14 pt-20">
          {messages.map((message) => (
            <AssistantMessage key={message.id} message={message} />
          ))}
          {reply.isPending && <TypingIndicator />}
        </ol>
      )}
      <div ref={endRef} />
      <AssistantComposer isBusy={reply.isPending} onSend={handleSend} />
    </main>
  );
}
