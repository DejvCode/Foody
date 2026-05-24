import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useCartStore = defineStore('cart', () => {
    const items = ref([])

    function addItem(menuItem){
        const existing = items.value.find(i => i.id === menuItem.id)
        if(existing){
            existing.quantity++
        }else{
            items.value.push({...menuItem, quantity: 1})
        }
    }

    function removeItem(id){
        items.value = items.value.filter(i => i.id !== id)
    }

    function updateQuantity(id, quantity){
        const item = items.value.find(i => i.id === id)
        if(item){
            if(quantity <= 0){
                removeItem(id)
            }else{
                item.quantity = quantity
            }
        }
    }

    function clearCart(){
        items.value = []
    }

    const total = computed(() => {
        return items.value.reduce((sum, item) => sum + item.price * item.quantity, 0).toFixed(2)
    })

    const count = computed(() => {
        return items.value.reduce((sum, item) => sum + item.quantity, 0)
    })

    return{
        items,
        addItem,
        removeItem,
        updateQuantity,
        clearCart,
        total,
        count
    }
})