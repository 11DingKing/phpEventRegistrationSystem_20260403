<template>
  <div class="not-found">
    <div class="content">
      <h1 class="code">404</h1>
      <h2 class="title">页面不存在</h2>
      <p class="desc">抱歉，您访问的页面不存在或已被删除</p>
      <el-button type="primary" size="large" @click="router.push('/')">
        返回首页
      </el-button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useRouter } from 'vue-router'

const router = useRouter()
</script>

<style scoped lang="scss">
.not-found {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, var(--color-gray-50) 0%, var(--color-gray-100) 100%);
  
  .content {
    text-align: center;
    
    .code {
      font-size: 120px;
      font-weight: var(--font-bold);
      background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      line-height: 1;
      margin-bottom: var(--spacing-4);
    }
    
    .title {
      font-size: var(--text-2xl);
      color: var(--color-gray-800);
      margin-bottom: var(--spacing-2);
    }
    
    .desc {
      color: var(--color-gray-500);
      margin-bottom: var(--spacing-6);
    }
  }
}
</style>
