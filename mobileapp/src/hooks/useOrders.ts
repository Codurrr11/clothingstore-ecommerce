"use client";

import { useQuery } from "@tanstack/react-query";
import { getOrderHistory } from "@/services/orders";

export function useOrders() {
  const history = useQuery({ queryKey: ["order-history"], queryFn: getOrderHistory, refetchOnMount: "always" });
  return {
    orders: history.data ?? [],
    isLoading: history.isPending,
    isError: history.isError,
    refetch: history.refetch,
  };
}
